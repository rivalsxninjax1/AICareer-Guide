<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;
use RuntimeException;

/**
 * "Continue with Google" using OpenID Connect (authorization code flow).
 *
 * Protections: state (CSRF), nonce (replay), PKCE S256 (code interception), and full ID-token
 * validation: RS256 signature against Google's published keys, issuer, audience, expiry,
 * issued-at and email_verified. No Google JavaScript is loaded, so the strict CSP stays intact.
 */
final class GoogleAuth
{
    private const ISSUERS = ['https://accounts.google.com', 'accounts.google.com'];

    public static function enabled(): bool
    {
        return (string) env('GOOGLE_CLIENT_ID') !== '' && (string) env('GOOGLE_CLIENT_SECRET') !== '';
    }

    public static function redirectUri(): string
    {
        return app_url('/auth/google/callback');
    }

    /** Build the Google sign-in URL and the secrets that must be kept in the session. */
    public static function begin(): array
    {
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $verifier = self::b64url(random_bytes(48));
        $challenge = self::b64url(hash('sha256', $verifier, true));
        $url = env('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth') . '?' . http_build_query([
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ]);
        return ['url' => $url, 'state' => $state, 'nonce' => $nonce, 'verifier' => $verifier, 'at' => time()];
    }

    /** Exchange the code and return the validated ID-token claims. Throws RuntimeException with a user-safe message. */
    public static function finish(string $code, string $verifier, string $nonce): array
    {
        $res = Http::request('POST', (string) env('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token'), [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
        ], http_build_query([
            'code' => $code,
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
            'code_verifier' => $verifier,
        ]), 20);
        $data = json_decode($res['body'], true);
        if ($res['status'] !== 200 || empty($data['id_token'])) {
            $err = is_array($data) ? (string) ($data['error'] ?? '') : '';
            throw new RuntimeException($err === 'redirect_uri_mismatch'
                ? 'Google sign-in is misconfigured: the redirect URI in Google Cloud must be exactly ' . self::redirectUri()
                : 'Google sign-in failed. Please try again.' . ($err ? " ($err)" : ''));
        }
        $claims = self::verifyIdToken((string) $data['id_token']);
        if (!hash_equals($nonce, (string) ($claims['nonce'] ?? ''))) {
            throw new RuntimeException('Google sign-in failed a security check (nonce). Please try again.');
        }
        if (($claims['email_verified'] ?? false) !== true && ($claims['email_verified'] ?? '') !== 'true') {
            throw new RuntimeException('Your Google email address is not verified, so it cannot be used to sign in.');
        }
        return $claims;
    }

    /** Verify an RS256 JWT against Google's JWKS and check the standard claims. */
    public static function verifyIdToken(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new RuntimeException('Google returned a malformed sign-in token.');
        }
        [$h, $p, $sig] = $parts;
        $header = json_decode(self::b64urlDecode($h), true);
        $claims = json_decode(self::b64urlDecode($p), true);
        if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) {
            throw new RuntimeException('Google returned an unexpected sign-in token.');
        }
        $pem = self::publicKey((string) $header['kid']);
        if (openssl_verify("$h.$p", self::b64urlDecode($sig), $pem, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Google sign-in failed a security check (signature).');
        }
        $now = time();
        if (!in_array($claims['iss'] ?? '', self::ISSUERS, true)) {
            throw new RuntimeException('Google sign-in failed a security check (issuer).');
        }
        $aud = $claims['aud'] ?? '';
        if (!(is_string($aud) ? hash_equals((string) env('GOOGLE_CLIENT_ID'), $aud) : in_array(env('GOOGLE_CLIENT_ID'), (array) $aud, true))) {
            throw new RuntimeException('Google sign-in failed a security check (audience).');
        }
        if ((int) ($claims['exp'] ?? 0) < $now - 60 || (int) ($claims['iat'] ?? 0) > $now + 300) {
            throw new RuntimeException('Google sign-in token expired. Please try again.');
        }
        if (empty($claims['sub']) || empty($claims['email'])) {
            throw new RuntimeException('Google did not share your email address.');
        }
        return $claims;
    }

    /** Google's signing keys (JWKS), cached. Unknown kid → refresh once (key rotation). */
    private static function publicKey(string $kid): string
    {
        $url = (string) env('GOOGLE_JWKS_URL', 'https://www.googleapis.com/oauth2/v3/certs');
        $cacheKey = hash('sha256', 'jwks:' . $url);
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $row = $attempt === 0 ? DB::one('SELECT body FROM http_cache WHERE ckey = ? AND expires_at > ?', [$cacheKey, now_utc()]) : null;
            $body = $row['body'] ?? null;
            if ($body === null) {
                $res = Http::request('GET', $url, ['Accept: application/json'], null, 15);
                if ($res['status'] !== 200) {
                    throw new RuntimeException('Could not reach Google to verify sign-in. Please try again.');
                }
                $body = $res['body'];
                $ttl = preg_match('/max-age=(\d+)/', $res['headers']['cache-control'] ?? '', $m) ? min(86400, (int) $m[1]) : 3600;
                DB::run('REPLACE INTO http_cache (ckey, status, body, expires_at) VALUES (?, 200, ?, ?)', [$cacheKey, $body, gmdate('Y-m-d H:i:s', time() + $ttl)]);
            }
            foreach ((json_decode($body, true)['keys'] ?? []) as $k) {
                if (($k['kid'] ?? '') === $kid && ($k['kty'] ?? '') === 'RSA') {
                    return self::jwkToPem((string) $k['n'], (string) $k['e']);
                }
            }
        }
        throw new RuntimeException('Google sign-in failed a security check (unknown key).');
    }

    /** RSA JWK (n, e) → PEM public key, built as ASN.1 DER by hand (no libraries needed). */
    public static function jwkToPem(string $n, string $e): string
    {
        $mod = self::b64urlDecode($n);
        $exp = self::b64urlDecode($e);
        if (ord($mod[0]) > 0x7f) {
            $mod = "\0" . $mod;
        }
        if (ord($exp[0]) > 0x7f) {
            $exp = "\0" . $exp;
        }
        $int = static fn (string $v): string => "\x02" . self::derLen(strlen($v)) . $v;
        $rsaKey = "\x30" . self::derLen(strlen($int($mod) . $int($exp))) . $int($mod) . $int($exp);
        $algo = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00"; // rsaEncryption OID + NULL
        $bitString = "\x03" . self::derLen(strlen($rsaKey) + 1) . "\0" . $rsaKey;
        $spki = "\x30" . self::derLen(strlen($algo . $bitString)) . $algo . $bitString;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function derLen(int $len): string
    {
        if ($len < 0x80) {
            return chr($len);
        }
        $bytes = ltrim(pack('N', $len), "\0");
        return chr(0x80 | strlen($bytes)) . $bytes;
    }

    private static function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private static function b64urlDecode(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }
}
