<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\GoogleAuth;

final class AuthController extends Controller
{
    /** A real hash (same algorithm as user hashes) so unknown emails take as long as real ones. */
    private static function dummyHash(): string
    {
        $file = STORAGE_PATH . '/cache/dummy_hash';
        $h = is_file($file) ? trim((string) file_get_contents($file)) : '';
        if ($h === '' || password_get_info($h)['algo'] === null) {
            $h = Auth::hash(bin2hex(random_bytes(16)));
            @file_put_contents($file, $h, LOCK_EX);
        }
        return $h;
    }

    public function showLogin(): void
    {
        Response::view('auth/login', ['title' => 'Sign in'], 200, 'auth');
    }

    public function login(): void
    {
        $email = strtolower(Request::str('email', 191));
        $password = Request::str('password', 200);
        $ip = Request::ip();

        if (RateLimiter::tooMany("login:$ip:$email", 5, 900) || !RateLimiter::hit("login-ip:$ip", 40, 900)) {
            Logger::warning('Login throttled', ['ip' => $ip]);
            $this->back(['Too many sign-in attempts. Please wait 15 minutes and try again.'], '/login', ['email' => $email]);
        }

        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? DB::one('SELECT * FROM users WHERE email = ?', [$email]) : null;
        $valid = password_verify($password, $user['password_hash'] ?? self::dummyHash()) && $user !== null;

        if (!$valid) {
            RateLimiter::hit("login:$ip:$email", 5, 900);
            Logger::info('Login failed', ['ip' => $ip]);
            $this->back(['Email or password is incorrect.'], '/login', ['email' => $email]);
        }
        if ($user['status'] !== 'active') {
            $this->back(['This account is disabled. Contact the site owner.'], '/login', ['email' => $email]);
        }
        if (env_bool('REQUIRE_EMAIL_VERIFICATION') && !$user['email_verified_at']) {
            Session::set('verify_email', $user['email']);
            $this->back(['Please confirm your email first. Check your inbox, or resend the link below.'], '/login', ['email' => $email]);
        }
        if (password_needs_rehash($user['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
            DB::update('users', ['password_hash' => Auth::hash($password)], 'id = ?', [$user['id']]);
        }
        RateLimiter::clear("login:$ip:$email");
        Auth::signIn($user, 'password');
        Logger::info('Login', ['user' => $user['id']]);
        $intended = (string) Session::get('intended', '/dashboard');
        Session::forget('intended');
        Response::redirect(str_starts_with($intended, '/') ? $intended : '/dashboard');
    }

    public function showRegister(): void
    {
        if (!env_bool('REGISTRATION_OPEN', true)) {
            Response::abort(403, 'Sign-ups are closed at the moment.');
        }
        Response::view('auth/register', ['title' => 'Create your account'], 200, 'auth');
    }

    public function register(): void
    {
        if (!env_bool('REGISTRATION_OPEN', true)) {
            Response::abort(403, 'Sign-ups are closed at the moment.');
        }
        $ip = Request::ip();
        if (!RateLimiter::hit("register:$ip", 5, 3600)) {
            $this->back(['Too many sign-ups from your network. Please try again later.'], '/register');
        }
        // Honeypot: real people never fill this hidden field.
        if (Request::str('website') !== '') {
            Response::redirect('/login');
        }
        $name = Request::str('name', 100);
        $email = strtolower(Request::str('email', 191));
        $password = Request::str('password', 200);
        $confirm = Request::str('password_confirmation', 200);

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($p = Auth::passwordProblem($password, $email)) {
            $errors[] = 'Password: ' . $p;
        }
        if ($password !== $confirm) {
            $errors[] = 'The two passwords do not match.';
        }
        if (!$errors && DB::value('SELECT id FROM users WHERE email = ?', [$email])) {
            $errors[] = 'An account with this email already exists. Try signing in or resetting your password.';
        }
        if ($errors) {
            $this->back($errors, '/register', ['name' => $name, 'email' => $email]);
        }

        $id = DB::insert('users', [
            'email' => $email,
            'password_hash' => Auth::hash($password),
            'name' => $name,
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);
        Logger::info('Registered', ['user' => $id]);

        if (env_bool('REQUIRE_EMAIL_VERIFICATION')) {
            $this->sendVerification(DB::one('SELECT * FROM users WHERE id = ?', [$id]));
            Session::set('verify_email', $email);
            $this->ok('Account created. We sent a confirmation link to ' . $email . '. Open it to sign in.', '/login');
        }
        Auth::signIn(DB::one('SELECT * FROM users WHERE id = ?', [$id]), 'password');
        $this->ok('Welcome! Start by adding your GitHub and LinkedIn details.', '/profile?welcome=1');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::start();
        $this->ok('You have been signed out.', '/login');
    }

    // ── Continue with Google ──────────────────────────────────────────────────────

    public function googleStart(): void
    {
        if (!GoogleAuth::enabled()) {
            Response::abort(404);
        }
        if (!RateLimiter::hit('google:' . Request::ip(), 30, 600)) {
            $this->back(['Too many sign-in attempts. Please wait a few minutes.'], '/login');
        }
        $g = GoogleAuth::begin();
        Session::set('google_oauth', ['state' => $g['state'], 'nonce' => $g['nonce'], 'verifier' => $g['verifier'], 'at' => $g['at']]);
        header('Location: ' . $g['url'], true, 302); // external redirect to accounts.google.com
        exit;
    }

    public function googleCallback(): void
    {
        $saved = Session::get('google_oauth');
        Session::forget('google_oauth'); // one use only
        if (Request::query('error') !== '') {
            $this->back([Request::query('error') === 'access_denied' ? 'Google sign-in was cancelled.' : 'Google sign-in failed. Please try again.'], '/login');
        }
        if (!is_array($saved) || time() - (int) $saved['at'] > 600 || !hash_equals((string) $saved['state'], Request::query('state'))) {
            Logger::warning('Google callback with bad/expired state', ['ip' => Request::ip()]);
            $this->back(['Google sign-in expired or was not started here. Please try again.'], '/login');
        }
        try {
            $claims = GoogleAuth::finish(Request::query('code'), (string) $saved['verifier'], (string) $saved['nonce']);
        } catch (\RuntimeException $e) {
            Logger::warning('Google sign-in rejected', ['reason' => $e->getMessage()]);
            $this->back([$e->getMessage()], '/login');
        }

        $sub = mb_substr((string) $claims['sub'], 0, 64);
        $email = strtolower((string) $claims['email']);
        $name = mb_substr(trim((string) ($claims['name'] ?? '')) ?: explode('@', $email)[0], 0, 100);
        $picture = is_https_url((string) ($claims['picture'] ?? '')) ? mb_substr((string) $claims['picture'], 0, 500) : null;

        $user = DB::one('SELECT * FROM users WHERE google_sub = ?', [$sub]);
        if (!$user) {
            // Same verified email already registered with a password → link the accounts.
            $user = DB::one('SELECT * FROM users WHERE email = ?', [$email]);
            if ($user) {
                DB::update('users', ['google_sub' => $sub, 'avatar_url' => $picture, 'email_verified_at' => $user['email_verified_at'] ?: now_utc(), 'updated_at' => now_utc()], 'id = ?', [$user['id']]);
                Logger::info('Google account linked', ['user' => $user['id']]);
            } else {
                if (!env_bool('REGISTRATION_OPEN', true)) {
                    $this->back(['Sign-ups are closed at the moment.'], '/login');
                }
                $id = DB::insert('users', [
                    'email' => $email,
                    'password_hash' => Auth::hash(bin2hex(random_bytes(32))), // unusable until they set one
                    'password_set' => 0,
                    'name' => $name,
                    'google_sub' => $sub,
                    'avatar_url' => $picture,
                    'email_verified_at' => now_utc(),
                    'created_at' => now_utc(),
                    'updated_at' => now_utc(),
                ]);
                Logger::info('Registered with Google', ['user' => $id]);
                $user = ['id' => $id, 'new' => true];
            }
        } elseif ($picture && $picture !== $user['avatar_url']) {
            DB::update('users', ['avatar_url' => $picture], 'id = ?', [$user['id']]);
        }
        $user = array_merge(DB::one('SELECT * FROM users WHERE id = ?', [$user['id']]), ['new' => !empty($user['new'])]);
        if ($user['status'] !== 'active') {
            $this->back(['This account is disabled. Contact the site owner.'], '/login');
        }
        Auth::signIn($user, 'google');
        if ($user['new']) {
            $this->ok('Welcome, ' . $user['name'] . '! Start by adding your GitHub and LinkedIn details.', '/profile?welcome=1');
        }
        $intended = (string) Session::get('intended', '/dashboard');
        Session::forget('intended');
        Response::redirect(str_starts_with($intended, '/') ? $intended : '/dashboard');
    }

    // ── Email verification ────────────────────────────────────────────────────────

    public function verify(): void
    {
        $user = $this->consumeToken('verify', Request::query('token'));
        if (!$user) {
            $this->back(['That confirmation link is invalid or has expired. Sign in to get a new one.'], '/login');
        }
        DB::update('users', ['email_verified_at' => now_utc()], 'id = ?', [$user['id']]);
        $this->ok('Email confirmed. You can sign in now.', '/login');
    }

    public function resendVerification(): void
    {
        $email = (string) Session::get('verify_email', '');
        if ($email !== '' && RateLimiter::hit('resend:' . $email, 3, 3600)) {
            $u = DB::one('SELECT * FROM users WHERE email = ? AND email_verified_at IS NULL', [$email]);
            if ($u) {
                $this->sendVerification($u);
            }
        }
        $this->ok('If that account still needs confirming, a new link is on its way.', '/login');
    }

    private function sendVerification(array $user): void
    {
        $token = $this->makeToken((int) $user['id'], 'verify', 48 * 3600);
        $link = app_url('/verify-email?token=' . $token);
        Mailer::send($user['email'], 'Confirm your ' . app_name() . ' account', View::partial('emails/verify', ['user' => $user, 'link' => $link]), View::partial('emails/html', [
            'heading' => 'Confirm your email',
            'intro' => 'Hi ' . $user['name'] . ', click the button below to confirm your email address and finish creating your account.',
            'button' => 'Confirm my email',
            'link' => $link,
            'note' => "This link expires in 48 hours. If you didn't create an account, you can ignore this email.",
        ]));
    }

    // ── Password reset ────────────────────────────────────────────────────────────

    public function showForgot(): void
    {
        Response::view('auth/forgot', ['title' => 'Reset your password'], 200, 'auth');
    }

    public function forgot(): void
    {
        $email = strtolower(Request::str('email', 191));
        $ip = Request::ip();
        if (RateLimiter::hit("forgot:$ip", 5, 3600) && RateLimiter::hit("forgot:$email", 3, 3600)) {
            $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? DB::one("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]) : null;
            if ($u) {
                DB::run("UPDATE user_tokens SET used_at = ? WHERE user_id = ? AND type = 'reset' AND used_at IS NULL", [now_utc(), $u['id']]);
                $token = $this->makeToken((int) $u['id'], 'reset', 3600);
                $link = app_url('/reset-password?token=' . $token);
                Mailer::send($u['email'], 'Reset your ' . app_name() . ' password', View::partial('emails/reset', ['user' => $u, 'link' => $link]), View::partial('emails/html', [
                    'heading' => 'Reset your password',
                    'intro' => 'Hi ' . $u['name'] . ', someone (hopefully you) asked to reset your password. Click the button to choose a new one.',
                    'button' => 'Choose a new password',
                    'link' => $link,
                    'note' => "The link expires in 1 hour and works once. If you didn't ask for this, ignore this email; your password stays the same.",
                ]));
            }
        }
        // Same answer whether or not the email exists (no account enumeration).
        $this->ok('If an account exists for that email, a reset link is on its way. It expires in 1 hour.', '/login');
    }

    public function showReset(): void
    {
        $token = Request::query('token');
        if (!$this->peekToken('reset', $token)) {
            $this->back(['That reset link is invalid or has expired. Request a new one.'], '/forgot-password');
        }
        Response::view('auth/reset', ['title' => 'Choose a new password', 'token' => $token], 200, 'auth');
    }

    public function reset(): void
    {
        $token = Request::str('token', 200);
        $password = Request::str('password', 200);
        $user = $this->peekToken('reset', $token);
        if (!$user) {
            $this->back(['That reset link is invalid or has expired.'], '/forgot-password');
        }
        if ($p = Auth::passwordProblem($password, $user['email'])) {
            $this->back(['Password: ' . $p], '/reset-password?token=' . urlencode($token));
        }
        if ($password !== Request::str('password_confirmation', 200)) {
            $this->back(['The two passwords do not match.'], '/reset-password?token=' . urlencode($token));
        }
        $this->consumeToken('reset', $token);
        // Bumping session_version signs the user out everywhere else.
        DB::run('UPDATE users SET password_hash = ?, password_set = 1, session_version = session_version + 1, email_verified_at = COALESCE(email_verified_at, ?), updated_at = ? WHERE id = ?', [Auth::hash($password), now_utc(), now_utc(), $user['id']]);
        Logger::info('Password reset', ['user' => $user['id']]);
        $this->ok('Password changed. Please sign in.', '/login');
    }

    // ── Tokens (only the SHA-256 hash is stored) ─────────────────────────────────

    private function makeToken(int $userId, string $type, int $ttl): string
    {
        $token = bin2hex(random_bytes(32));
        DB::insert('user_tokens', ['user_id' => $userId, 'type' => $type, 'token_hash' => hash('sha256', $token), 'expires_at' => gmdate('Y-m-d H:i:s', time() + $ttl), 'created_at' => now_utc()]);
        return $token;
    }

    private function peekToken(string $type, string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return DB::one(
            'SELECT u.* FROM user_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND t.type = ? AND t.used_at IS NULL AND t.expires_at > ?',
            [hash('sha256', $token), $type, now_utc()]
        );
    }

    private function consumeToken(string $type, string $token): ?array
    {
        $user = $this->peekToken($type, $token);
        if ($user) {
            DB::run('UPDATE user_tokens SET used_at = ? WHERE token_hash = ?', [now_utc(), hash('sha256', $token)]);
        }
        return $user;
    }
}
