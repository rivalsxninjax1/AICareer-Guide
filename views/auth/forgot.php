<h1>Reset your password</h1>
<p class="muted">Enter your account email and we'll send you a reset link.</p>
<?php if (!App\Core\Mailer::enabled()): ?>
<div class="alert alert-warn"><?= icon('alert') ?><p>Email isn't set up on this site yet, so reset links can't be delivered. Contact the site owner.</p></div>
<?php endif; ?>
<form method="post" action="/forgot-password">
  <?= csrf_field() ?>
  <div class="field">
    <label for="email">Email</label>
    <input class="input" id="email" name="email" type="email" autocomplete="email" required autofocus>
  </div>
  <button class="btn btn-block" type="submit">Send reset link</button>
</form>
<p class="muted"><a href="/login">Back to sign in</a></p>
