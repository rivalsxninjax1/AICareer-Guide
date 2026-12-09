<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;
use App\Core\Logger;
use RuntimeException;

/**
 * Dependency-free Web Push (RFC 8030 + VAPID RFC 8292).
 *
 * We send "tickle" pushes with no payload, so no message encryption is needed. When the push
 * arrives, the service worker asks /push/pending for the reminder text, identifying itself by
 * its secret subscription endpoint. Works with Chrome, Edge, Firefox and Safari (macOS, and
 * iOS 16.4+ when the site is added to the home screen).
 */
final class WebPush
{
    /** Push services we will POST to. Anything else is rejected (prevents SSRF via fake endpoints). */
    private const ALLOWED_HOSTS = [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        'web.push.apple.com',
    ];
    private const ALLOWED_SUFFIXES = ['.push.services.mozilla.com', '.notify.windows.com', '.push.apple.com'];

    public static function validEndpoint(string $endpoint): bool
    {
        if (!is_https_url($endpoint) || strlen($endpoint) > 1000) {
            return false;
        }
        $host = strtolower((string) parse_url($endpoint, PHP_URL_HOST));
        if (in_array($host, self::ALLOWED_HOSTS, true)) {
            return true;
        }
        foreach (self::ALLOWED_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }
        return false;
    }

    // ── VAPID keys ────────────────────────────────────────────────────────────────

    /** @return array{public:string, private_pem:string} public = base64url uncompressed P-256 point */
    public static function keys(): array
    {
        $pub = env('VAPID_PUBLIC_KEY');
        $privB64 = env('VAPID_PRIVATE_KEY_PEM_B64');
        if ($pub && $privB64) {
            return ['public' => $pub, 'private_pem' => (string) base64_decode($privB64, true)];
        }
        $file = STORAGE_PATH . '/keys/vapid.json';
        if (is_file($file)) {
            $k = json_decode((string) file_get_contents($file), true);
            if (!empty($k['public']) && !empty($k['private_pem'])) {
                return $k;
            }
        }
        $k = self::generateKeys();
        file_put_contents($file, json_encode($k), LOCK_EX);
        @chmod($file, 0600);
        return $k;
    }

    public static function generateKeys(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($key === false) {
            throw new RuntimeException('OpenSSL could not create an EC key (is the openssl extension enabled?)');
        }
        $d = openssl_pkey_get_details($key);
        openssl_pkey_export($key, $pem);
        $point = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
        return ['public' => self::b64url($point), 'private_pem' => $pem];
    }

    /** ES256 JWT for the push service's origin. */
    public static function vapidJwt(string $endpoint, array $keys, ?int $exp = null): string
    {
        $parts = parse_url($endpoint);
        $aud = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $header = self::b64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64url(json_encode([
            'aud' => $aud,
            'exp' => $exp ?? time() + 12 * 3600,
            'sub' => 'mailto:' . env('APP_CONTACT_EMAIL', 'admin@example.com'),
        ], JSON_UNESCAPED_SLASHES));
        $input = $header . '.' . $claims;
        if (!openssl_sign($input, $der, $keys['private_pem'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign the VAPID token.');
        }
        return $input . '.' . self::b64url(self::derToJose($der));
    }

    /** Convert an ASN.1 DER ECDSA signature to the raw 64-byte R||S form JWT requires. */
    public static function derToJose(string $der): string
    {
        $offset = 2;
        if (ord($der[1]) & 0x80) {
            $offset += ord($der[1]) & 0x7f;
        }
        $read = static function (string $der, int &$offset): string {
            if (ord($der[$offset]) !== 0x02) {
                throw new RuntimeException('Invalid DER signature');
            }
            $len = ord($der[$offset + 1]);
            $int = substr($der, $offset + 2, $len);
            $offset += 2 + $len;
            return str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
        };
        $r = $read($der, $offset);
        $s = $read($der, $offset);
        return $r . $s;
    }

    public static function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    // ── Sending ───────────────────────────────────────────────────────────────────

    /** Send a tickle to every subscription of a user. Returns number delivered to the push service. */
    public static function notifyUser(int $userId): int
    {
        $subs = DB::all('SELECT * FROM push_subscriptions WHERE user_id = ?', [$userId]);
        if (!$subs) {
            return 0;
        }
        $keys = self::keys();
        $sent = 0;
        foreach ($subs as $s) {
            if (!self::validEndpoint($s['endpoint'])) {
                DB::run('DELETE FROM push_subscriptions WHERE id = ?', [$s['id']]);
                continue;
            }
            $jwt = self::vapidJwt($s['endpoint'], $keys);
            $res = Http::request('POST', $s['endpoint'], [
                'TTL: 86400',
                'Urgency: normal',
                'Content-Length: 0',
                'Authorization: vapid t=' . $jwt . ', k=' . $keys['public'],
            ], '', 15);
            if ($res['status'] >= 200 && $res['status'] < 300) {
                $sent++;
                DB::update('push_subscriptions', ['last_used_at' => now_utc()], 'id = ?', [$s['id']]);
            } elseif (in_array($res['status'], [404, 410], true)) {
                DB::run('DELETE FROM push_subscriptions WHERE id = ?', [$s['id']]); // unsubscribed / expired
            } else {
                Logger::warning('Push failed', ['status' => $res['status'], 'host' => parse_url($s['endpoint'], PHP_URL_HOST), 'error' => $res['error'], 'body' => mb_substr($res['body'], 0, 200)]);
            }
        }
        return $sent;
    }
}
