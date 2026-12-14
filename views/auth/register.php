<h1>Create your account</h1>
<p class="muted">Free. Takes a minute. Then add your GitHub and LinkedIn to get your verdict.</p>
<?php if (App\Services\GoogleAuth::enabled()): ?>
<a class="btn btn-ghost btn-block btn-google" href="/auth/google"><svg class="icon icon-lg" aria-hidden="true"><use href="/assets/img/icons.svg#google"></use></svg>Continue with Google</a>
<p class="divider"><span>or</span></p>
<?php endif; ?>
<form method="post" action="/register" novalidate>
  <?= csrf_field() ?>
  <div class="hp" aria-hidden="true"><label for="website">Leave empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
  <div class="field">
    <label for="name">Your name</label>
    <input class="input" id="name" name="name" autocomplete="name" required maxlength="100" value="<?= e(old('name')) ?>" autofocus>
  </div>
  <div class="field">
    <label for="email">Email</label>
    <input class="input" id="email" name="email" type="email" autocomplete="email" required value="<?= e(old('email')) ?>">
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input class="input" id="password" name="password" type="password" autocomplete="new-password" required minlength="10" aria-describedby="pw-hint">
    <span class="hint" id="pw-hint">At least 10 characters. A short sentence works well.</span>
  </div>
  <div class="field">
    <label for="password_confirmation">Confirm password</label>
    <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
  </div>
  <button class="btn btn-block" type="submit">Create account</button>
  <p class="hint">By creating an account you agree to how we handle your data, described in our <a href="/privacy">privacy note</a>.</p>
</form>
<p class="muted">Already have an account? <a href="/login">Sign in</a></p>
