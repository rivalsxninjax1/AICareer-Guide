<?php
/*
 * Google sign-in + admin tests against a FAKE Google (no network needed).
 *   php -S 127.0.0.1:8093 tests/fake_google.php
 *   php -S 127.0.0.1:8080 -t public tests/router.php
 *   php tests/google_e2e.php
 * Requires in .env: GOOGLE_CLIENT_ID=test-client.apps.googleusercontent.com, GOOGLE_CLIENT_SECRET=test-secret,
 * GOOGLE_AUTH_URL/TOKEN_URL/JWKS_URL pointing at the fake, ADMIN_EMAILS=boss@gmail.com
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
use App\Core\DB;

const BASE = 'http://127.0.0.1:8080';
$pass = 0; $fail = 0;
function check(bool $ok, string $what): void { global $pass, $fail; $ok ? $pass++ : $fail++; echo ($ok ? '  ok   ' : '  FAIL ') . $what . "\n"; }

final class C {
    public string $jar; public string $csrf = '';
    function __construct() { $this->jar = tempnam(sys_get_temp_dir(), 'gj'); }
    function req(string $m, string $path, array $d = []): array {
        $ch = curl_init(str_starts_with($path, 'http') ? $path : BASE . $path);
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $m, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_PROXY => '',
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_HTTPHEADER => ['Accept: text/html']]);
        if ($m === 'POST') { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($d + ['_token' => $this->csrf])); }
        $raw = (string) curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE); curl_close($ch);
        $body = substr($raw, $hs);
        if (preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $body, $mm)) { $this->csrf = $mm[1]; }
        preg_match('/^Location: (.*)$/mi', substr($raw, 0, $hs), $loc);
        return ['code' => $code, 'body' => $body, 'location' => trim($loc[1] ?? '')];
    }
    function get(string $p): array { return $this->req('GET', $p); }
    function post(string $p, array $d = []): array { return $this->req('POST', $p, $d); }
    /** Start Google sign-in; returns the query params Google would receive. */
    function startGoogle(): array { $r = $this->get('/auth/google'); parse_str((string) parse_url($r['location'], PHP_URL_QUERY), $q); $q['_location'] = $r['location']; return $q; }
    /** Simulate Google redirecting back with a code (the fake token endpoint reads the code file). */
    function finishGoogle(array $q, array $who, array $extra = [], ?string $state = null): array {
        $code = bin2hex(random_bytes(8));
        file_put_contents(sys_get_temp_dir() . "/fakegoogle/codes/$code.json", json_encode(['challenge' => $q['code_challenge'], 'nonce' => $extra['nonce'] ?? $q['nonce']] + $who + $extra));
        $r = $this->get('/auth/google/callback?' . http_build_query(['code' => $code, 'state' => $state ?? $q['state']]));
        $r['next'] = $r['location'] ? $this->get($r['location']) : null;
        return $r;
    }
}
function flashOf(array $r): string { return $r['next'] && preg_match('/class="alert[^"]*"[^>]*>.*?<p>(.*?)<\/p>/s', $r['next']['body'], $m) ? html_entity_decode($m[1]) : ''; }

DB::run("DELETE FROM users WHERE email IN ('newg@gmail.com','linkme@gmail.com','boss@gmail.com','bad@gmail.com')");
DB::run('DELETE FROM rate_limits');
DB::run("DELETE FROM http_cache WHERE body LIKE '%kid-1%'");

echo "Google button & redirect\n";
$a = new C();
check(str_contains($a->get('/login')['body'], 'Continue with Google'), 'login page shows Continue with Google');
check(str_contains($a->get('/register')['body'], 'Continue with Google'), 'sign-up page shows Continue with Google');
$q = $a->startGoogle();
check(str_starts_with($q['_location'], 'http://127.0.0.1:8093/auth?'), 'redirects to Google');
check($q['redirect_uri'] === 'http://127.0.0.1:8080/auth/google/callback' && $q['scope'] === 'openid email profile', 'correct redirect URI and scopes');
check(($q['code_challenge_method'] ?? '') === 'S256' && strlen($q['code_challenge']) >= 43 && strlen($q['state']) === 32 && strlen($q['nonce']) === 32, 'PKCE S256 + state + nonce sent');

echo "New user signs up with Google\n";
$r = $a->finishGoogle($q, ['sub' => 'g-1001', 'email' => 'NewG@gmail.com', 'name' => 'New Googler']);
check(str_contains($r['location'], '/profile?welcome=1'), 'lands on profile (welcome)');
$u = DB::one("SELECT * FROM users WHERE email = 'newg@gmail.com'");
check($u && $u['google_sub'] === 'g-1001' && $u['email_verified_at'] && (int) $u['password_set'] === 0, 'account created: Google-linked, email verified, no password yet');
check((int) DB::value("SELECT COUNT(*) FROM login_events WHERE user_id = ? AND method = 'google'", [$u['id']]) === 1, 'sign-in recorded (method google)');
check($a->get('/dashboard')['code'] === 200, 'signed in');

echo "Attacks are rejected\n";
$replay = $a->get('/auth/google/callback?code=x&state=' . $q['state']);
check(str_ends_with($replay['location'], '/login'), 'replayed callback (state already used) rejected');
$b = new C();
$tests = [
    'forged signature (other key)' => [['evil' => true], 'signature'],
    'wrong audience (token for another app)' => [['override' => ['aud' => 'someone-else.apps.googleusercontent.com']], 'audience'],
    'wrong issuer' => [['override' => ['iss' => 'https://evil.example']], 'issuer'],
    'expired token' => [['override' => ['exp' => time() - 3600, 'iat' => time() - 7200]], 'expired'],
    'replayed token (nonce mismatch)' => [['nonce' => 'not-the-session-nonce'], 'nonce'],
    'unverified Google email' => [['override' => ['email_verified' => false]], 'not verified'],
];
foreach ($tests as $what => [$extra, $expect]) {
    $qq = $b->startGoogle();
    $r = $b->finishGoogle($qq, ['sub' => 'g-bad', 'email' => 'bad@gmail.com', 'name' => 'Bad'], $extra);
    check(str_ends_with($r['location'], '/login') && stripos(flashOf($r), $expect) !== false, "$what → \"" . flashOf($r) . '"');
}
$qq = $b->startGoogle();
$r = $b->finishGoogle($qq, ['sub' => 'g-bad', 'email' => 'bad@gmail.com', 'name' => 'Bad'], [], 'forged-state-value-000000000000');
check(str_ends_with($r['location'], '/login'), 'forged state rejected');
$qq = $b->startGoogle();
$qq['code_challenge'] = 'stolen-code-without-the-pkce-secret_aaaaaaaaaaa';
$r = $b->finishGoogle($qq, ['sub' => 'g-bad', 'email' => 'bad@gmail.com', 'name' => 'Bad']);
check(str_ends_with($r['location'], '/login') && str_contains(flashOf($r), 'invalid_grant'), 'stolen code without PKCE verifier rejected');
check(!DB::value("SELECT 1 FROM users WHERE email = 'bad@gmail.com'"), 'no account created by any attack');

echo "Linking an existing password account\n";
$c = new C(); $c->get('/register');
$c->post('/register', ['name' => 'Link Me', 'email' => 'linkme@gmail.com', 'password' => 'violet harbour 42x', 'password_confirmation' => 'violet harbour 42x']);
$id = (int) DB::value("SELECT id FROM users WHERE email = 'linkme@gmail.com'");
$c->get('/dashboard');
$c->post('/logout');
$r = $c->finishGoogle($c->startGoogle(), ['sub' => 'g-2002', 'email' => 'linkme@gmail.com', 'name' => 'Link Me']);
check(str_ends_with($r['location'], '/dashboard') && (int) DB::value("SELECT id FROM users WHERE google_sub = 'g-2002'") === $id, 'same email → same account, Google linked');
check((int) DB::value('SELECT password_set FROM users WHERE id = ?', [$id]) === 1, 'existing password still works alongside Google');

echo "Google-only user sets a password\n";
$a->get('/settings');
$a->post('/settings/password', ['password' => 'fresh harbour key 9', 'password_confirmation' => 'fresh harbour key 9']);
$d = new C(); $d->get('/login');
$r = $d->post('/login', ['email' => 'newg@gmail.com', 'password' => 'fresh harbour key 9']);
check(str_ends_with($r['location'], '/dashboard'), 'can now also sign in with a password');

echo "Admin\n";
check($a->get('/admin')['code'] === 403, 'normal user cannot open /admin');
check($a->get('/admin/users/' . $id)['code'] === 403, 'normal user cannot open a user page');
$boss = new C();
$r = $boss->finishGoogle($boss->startGoogle(), ['sub' => 'g-3003', 'email' => 'boss@gmail.com', 'name' => 'The Boss']);
check(DB::value("SELECT role FROM users WHERE email = 'boss@gmail.com'") === 'admin', 'ADMIN_EMAILS user becomes admin on Google sign-in');
$adm = $boss->get('/admin');
check($adm['code'] === 200 && str_contains($adm['body'], 'Recent sign-ins') && str_contains($adm['body'], 'newg@gmail.com') && str_contains($adm['body'], 'Link Me'), 'admin sees recent sign-ins with names and emails');
check(str_contains($adm['body'], 'lh3.googleusercontent.com/a/test-photo'), 'Google profile photos shown');
DB::run("UPDATE users SET github_username = 'octocat', linkedin_url = 'https://www.linkedin.com/in/link-me', target_role = 'Cloud Engineer', profile_text = 'SECRET CV TEXT' WHERE id = ?", [$id]);
$det = $boss->get('/admin/users/' . $id);
check($det['code'] === 200 && str_contains($det['body'], 'github.com/octocat') && str_contains($det['body'], 'linkedin.com/in/link-me') && str_contains($det['body'], 'Cloud Engineer'), 'user page shows public details (GitHub, LinkedIn, role)');
check(str_contains($det['body'], 'Sign-in history') && str_contains($det['body'], 'Google') && str_contains($det['body'], 'Password'), 'user page shows sign-in history with methods');
check(!str_contains($det['body'], 'SECRET CV TEXT'), 'private CV text is NOT shown to the admin');
$srch = $boss->get('/admin?q=octocat');
$usersTable = substr($srch['body'], (int) strpos($srch['body'], '<h2>Users</h2>'));
check(str_contains($usersTable, 'Link Me') && !str_contains($usersTable, 'New Googler'), 'admin search by GitHub username filters the user list');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
