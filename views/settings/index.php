<?php /** @var array $user @var array $devices @var bool $mailEnabled @var array $timezones */ ?>
<div class="page-head"><div><h1>Settings</h1><p>Reminders, password and your data.</p></div></div>

<div class="stack narrow">
  <section class="panel" id="notifications">
    <h2 class="row"><?= icon('bell') ?>Reminders</h2>
    <p class="muted">Once a day, at your chosen time, we remind you what's due and what to do next.</p>

    <div class="panel-flat" data-push-box>
      <strong>Browser notifications on this device</strong>
      <p class="small muted" data-push-status>Checking…</p>
      <div class="row">
        <button class="btn btn-sm" type="button" data-push-enable hidden><?= icon('bell') ?>Turn on notifications</button>
        <button class="btn btn-sm btn-ghost" type="button" data-push-test hidden>Send a test</button>
        <button class="btn btn-sm btn-ghost" type="button" data-push-disable hidden>Turn off on this device</button>
      </div>
      <p class="hint">On iPhone and iPad, first add this site to your Home Screen (Share, then Add to Home Screen), then open it from there.</p>
    </div>

    <form method="post" action="/settings/notifications">
      <?= csrf_field() ?>
      <label class="check"><input type="checkbox" name="reminders_enabled" value="1"<?= $user['reminders_enabled'] ? ' checked' : '' ?>><span><strong>Daily study reminder</strong><br><span class="hint">Only sent when you have an active learning path.</span></span></label>
      <label class="check"><input type="checkbox" name="email_reminders" value="1"<?= $user['email_reminders'] ? ' checked' : '' ?><?= $mailEnabled ? '' : ' disabled' ?>><span><strong>Also send by email</strong><br><span class="hint"><?= $mailEnabled ? 'To ' . e($user['email']) . '.' : 'Email isn\'t set up on this site yet.' ?></span></span></label>
      <div class="input-row">
        <div class="field">
          <label for="reminder_hour">Remind me at</label>
          <select class="input" id="reminder_hour" name="reminder_hour">
            <?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>"<?= (int) $user['reminder_hour'] === $h ? ' selected' : '' ?>><?= e(date('g A', mktime($h, 0))) ?></option><?php endfor; ?>
          </select>
        </div>
        <div class="field">
          <label for="timezone">Time zone</label>
          <select class="input" id="timezone" name="timezone" data-timezone data-current="<?= e($user['timezone']) ?>">
            <?php foreach ($timezones as $tz): ?><option<?= $user['timezone'] === $tz ? ' selected' : '' ?>><?= e($tz) ?></option><?php endforeach; ?>
          </select>
          <span class="hint" data-tz-hint></span>
        </div>
      </div>
      <button class="btn" type="submit">Save reminder settings</button>
    </form>

    <?php if ($devices): ?>
    <h3>Devices with notifications</h3>
    <ul class="list-clean">
      <?php foreach ($devices as $d): ?>
        <li class="row spread"><span class="small"><?= e(mb_substr((string) $d['user_agent'], 0, 80) ?: 'Unknown browser') ?><br><span class="muted">Added <?= e(nice_date($d['created_at'])) ?></span></span>
          <form method="post" action="/push/unsubscribe"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit">Remove</button></form></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

  <section class="panel" id="security">
    <h2>Change password</h2>
    <form method="post" action="/settings/password">
      <?= csrf_field() ?>
      <div class="field"><label for="current_password">Current password</label><input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
      <div class="input-row">
        <div class="field"><label for="password">New password</label><input class="input" id="password" name="password" type="password" autocomplete="new-password" minlength="10" required></div>
        <div class="field"><label for="password_confirmation">Confirm new password</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
      </div>
      <button class="btn" type="submit">Change password</button>
      <p class="hint">Changing your password signs you out on all other devices.</p>
    </form>
  </section>

  <section class="panel">
    <h2>Your data</h2>
    <p class="muted">Download everything we store about you: profile, analyses, paths, tasks and activity.</p>
    <a class="btn btn-ghost" href="/settings/export"><?= icon('download') ?>Download my data</a>
  </section>

  <section class="panel" id="danger">
    <h2>Delete account</h2>
    <p class="muted">Permanently deletes your account, analyses, paths, tasks and notifications. This can't be undone.</p>
    <form method="post" action="/settings/delete">
      <?= csrf_field() ?>
      <div class="input-row">
        <div class="field"><label for="del-pw">Password</label><input class="input" id="del-pw" name="password" type="password" autocomplete="current-password" required></div>
        <div class="field"><label for="del-confirm">Type DELETE to confirm</label><input class="input" id="del-confirm" name="confirm" required pattern="DELETE" autocomplete="off"></div>
      </div>
      <button class="btn btn-danger" type="submit">Delete my account</button>
    </form>
  </section>
</div>
