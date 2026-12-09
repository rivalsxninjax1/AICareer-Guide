<h1>Choose a new password</h1>
<form method="post" action="/reset-password">
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="field">
    <label for="password">New password</label>
    <input class="input" id="password" name="password" type="password" autocomplete="new-password" required minlength="10" autofocus>
    <span class="hint">At least 10 characters. You'll be signed out on other devices.</span>
  </div>
  <div class="field">
    <label for="password_confirmation">Confirm new password</label>
    <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
  </div>
  <button class="btn btn-block" type="submit">Change password</button>
</form>
