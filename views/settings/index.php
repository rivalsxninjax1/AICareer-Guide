<?php /** @var array $user @var array $devices @var bool $mailEnabled @var array $timezones */
$studyDays = App\Services\CalendarFeed::studyDays($user);
$dayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
$dayText = count($studyDays) === 7 ? 'every day' : implode(', ', array_map(static fn ($d) => $dayNames[$d], $studyDays));
$calUrl = $user['calendar_token'] ? app_url('/calendar.ics?token=' . $user['calendar_token']) : null;
?>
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
      <fieldset class="field">
        <legend class="label">My study days</legend>
        <div class="daypick">
          <?php foreach ($dayNames as $n => $label): ?>
            <label><input type="checkbox" name="study_days[]" value="<?= $n ?>"<?= in_array($n, $studyDays, true) ? ' checked' : '' ?>><?= $label ?></label>
          <?php endforeach; ?>
        </div>
        <span class="hint">Reminders only come on these days. Fewer, fixed days you actually keep beat every day.</span>
      </fieldset>
      <p class="panel-flat small"><strong>Your plan:</strong> on <?= e($dayText) ?> at <?= e(date('g A', mktime((int) $user['reminder_hour'], 0))) ?>, I open my next task and work on it for at least 30 minutes.
        <span class="muted">Specific "when and where" plans like this are one of the most reliable ways to follow through.</span></p>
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

  <section class="panel" id="calendar">
    <h2 class="row"><?= icon('calendar') ?>Add to your calendar</h2>
    <p class="muted">Subscribe once in Google Calendar, Apple Calendar or Outlook. You'll see your study sessions on your study days and every task on its due date, and it updates by itself.</p>
    <?php if ($calUrl): ?>
      <div class="field">
        <label for="cal-url">Your private calendar link</label>
        <div class="copybox"><input class="input" id="cal-url" readonly value="<?= e($calUrl) ?>"><button class="btn btn-ghost btn-sm" type="button" data-copy="#cal-url">Copy</button></div>
        <span class="hint">Keep it private: anyone with this link can see your task list.</span>
      </div>
      <p class="row">
        <a class="btn btn-sm" href="<?= e(preg_replace('#^https?://#', 'webcal://', $calUrl)) ?>">Open in calendar app</a>
      </p>
      <details class="small"><summary>How to add it to Google Calendar</summary>
        <p class="muted">On a computer: calendar.google.com, then the + next to "Other calendars", then "From URL". Paste the link and add it. Google refreshes subscribed calendars every few hours.</p>
      </details>
      <div class="row">
        <form method="post" action="/settings/calendar"><?= csrf_field() ?><button class="link-btn small" type="submit">Make a new link (old one stops working)</button></form>
        <form method="post" action="/settings/calendar"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><button class="link-btn small" type="submit">Turn off</button></form>
      </div>
    <?php else: ?>
      <form method="post" action="/settings/calendar"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('calendar') ?>Create my calendar link</button></form>
    <?php endif; ?>
  </section>

  <section class="panel" id="security">
    <h2><?= (int) $user['password_set'] === 1 ? 'Change password' : 'Set a password' ?></h2>
    <?php if (!empty($user['google_sub'])): ?>
      <p class="row small"><svg class="icon" aria-hidden="true"><use href="/assets/img/icons.svg#google"></use></svg>You can sign in with Google<?= (int) $user['password_set'] === 1 ? ' or your password.' : '. Set a password below if you also want to sign in without Google.' ?></p>
    <?php endif; ?>
    <form method="post" action="/settings/password">
      <?= csrf_field() ?>
      <?php if ((int) $user['password_set'] === 1): ?>
      <div class="field"><label for="current_password">Current password</label><input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
      <?php endif; ?>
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
        <?php if ((int) $user['password_set'] === 1): ?>
        <div class="field"><label for="del-pw">Password</label><input class="input" id="del-pw" name="password" type="password" autocomplete="current-password" required></div>
        <?php endif; ?>
        <div class="field"><label for="del-confirm">Type DELETE to confirm</label><input class="input" id="del-confirm" name="confirm" required pattern="DELETE" autocomplete="off"></div>
      </div>
      <button class="btn btn-danger" type="submit">Delete my account</button>
    </form>
  </section>
</div>
