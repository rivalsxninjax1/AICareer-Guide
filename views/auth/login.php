<h1>Sign in</h1>
<p class="muted">Welcome back. Pick up where you left off.</p>
<?php if (App\Services\GoogleAuth::enabled()): ?>
<a class="btn btn-ghost btn-block btn-google" href="/auth/google"><svg class="icon icon-lg" aria-hidden="true"><use href="/assets/img/icons.svg#google"></use></svg>Continue with Google</a>
<p class="divider"><span>or</span></p>
<?php endif; ?>
<form method="post" action="/login" class="stack" novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="email">Email</label>
    <input class="input" id="email" name="email" type="email" autocomplete="email" required value="<?= e(old('email')) ?>" autofocus>
  </div>
  <div class="field">
    <div class="row spread"><label for="password">Password</label><a class="small" href="/forgot-password">Forgot password?</a></div>
    <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
  </div>
  <button class="btn btn-block" type="submit">Sign in</button>
</form>
<?php if (App\Core\Session::get('verify_email')): ?>
<form method="post" action="/verify-email/resend" class="small">
  <?= csrf_field() ?>
  <p class="muted">Didn't get the confirmation email? <button class="link-btn" type="submit">Send it again</button></p>
</form>
<?php endif; ?>
<?php if (env_bool('REGISTRATION_OPEN', true)): ?>
<p class="muted">New here? <a href="/register">Create a free account</a></p>
<?php endif; ?>
