<?php /** @var array $u @var array $reports @var ?array $path @var ?array $stats @var int $streak @var array $signins @var int $devices @var int $aiCalls */ ?>
<p class="small"><a href="/admin">Back to admin</a></p>
<div class="page-head">
  <div class="user-cell"><?= avatar($u, 'avatar avatar-lg') ?>
    <div><h1><?= e($u['name']) ?></h1><p><?= e($u['email']) ?> <?= $u['email_verified_at'] ? '<span class="badge badge-good">Verified</span>' : '<span class="badge badge-medium">Unverified</span>' ?>
      <?= $u['role'] === 'admin' ? '<span class="badge">Admin</span>' : '' ?> <?= $u['status'] !== 'active' ? '<span class="badge badge-high">Disabled</span>' : '' ?></p></div>
  </div>
</div>

<div class="grid grid-2">
  <section class="panel">
    <h2>Public profile</h2>
    <dl class="dl">
      <dt>Target role</dt><dd><?= e($u['target_role'] ?: '—') ?><?php if ($u['target_role']): ?> <span class="small muted">(<?= e(App\Services\Careers::get($u['target_role'], $u['career_field'])['field_label']) ?>)</span><?php endif; ?></dd>
      <dt>Experience</dt><dd><?= e(ucfirst($u['experience_level'])) ?>, <?= (int) $u['hours_per_week'] ?> h/week</dd>
      <dt>GitHub</dt><dd><?php if ($u['github_username']): ?><a href="https://github.com/<?= e($u['github_username']) ?>" target="_blank" rel="noopener noreferrer">github.com/<?= e($u['github_username']) ?></a><?php else: ?>—<?php endif; ?></dd>
      <dt>LinkedIn</dt><dd><?php if ($u['linkedin_url']): ?><a href="<?= e($u['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(preg_replace('#^https://(www\.)?#', '', $u['linkedin_url'])) ?></a><?php else: ?>—<?php endif; ?></dd>
      <dt>Portfolio</dt><dd><?php if (!empty($u['portfolio_url'])): ?><a href="<?= e($u['portfolio_url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(preg_replace('#^https://(www\.)?#', '', $u['portfolio_url'])) ?></a><?php else: ?>—<?php endif; ?></dd>
      <?php foreach (App\Services\ReportBuilder::userLinks($u) as $l): ?>
      <dt><?= e(App\Services\WebLinks::PLATFORM_LABELS[$l['platform']] ?? 'Link') ?></dt><dd><a href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(mb_strimwidth(preg_replace('#^https://(www\.)?#', '', $l['url']), 0, 48, '…')) ?></a></dd>
      <?php endforeach; ?>
      <dt>CV / LinkedIn text</dt><dd><?= mb_strlen((string) $u['profile_text']) >= 50 ? 'CV added' : 'No CV' ?>, <?= mb_strlen((string) ($u['linkedin_text'] ?? '')) >= 50 ? 'LinkedIn added' : 'no LinkedIn' ?> <span class="small muted">(content stays private)</span></dd>
      <dt>Time zone</dt><dd><?= e($u['timezone']) ?></dd>
    </dl>
  </section>
  <section class="panel">
    <h2>Account</h2>
    <dl class="dl">
      <dt>Joined</dt><dd><?= e(nice_date($u['created_at'])) ?></dd>
      <dt>Sign-in</dt><dd><?= $u['google_sub'] ? 'Google' . ((int) $u['password_set'] === 1 ? ' and password' : ' only') : 'Password' ?></dd>
      <dt>Sign-ins</dt><dd><?= (int) $u['login_count'] ?>, last <?= e(time_ago($u['last_login_at'])) ?></dd>
      <dt>Push devices</dt><dd><?= $devices ?></dd>
      <dt>AI calls</dt><dd><?= $aiCalls ?></dd>
    </dl>
  </section>
</div>

<section class="panel">
  <h2>Progress</h2>
  <?php if ($path && $stats): ?>
    <p><strong><?= e($path['title']) ?></strong> <span class="muted">(<?= e($path['status']) ?>)</span></p>
    <div class="bar"><span data-progress="<?= (int) $stats['percent'] ?>"></span></div>
    <div class="bar-label"><span><?= (int) $stats['percent'] ?>% complete, <?= (int) $stats['tasks_done'] ?>/<?= (int) $stats['tasks_total'] ?> tasks</span><span>Readiness <?= (int) $stats['readiness'] ?>, streak <?= $streak ?> days</span></div>
  <?php else: ?><p class="muted">No learning path yet.</p><?php endif; ?>
  <?php if ($reports): ?>
  <h3>Analyses</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Role</th><th>Readiness</th><th>GitHub</th><th>Profile</th><th>AI</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($reports as $r): ?>
      <tr><td class="small"><?= e(nice_date($r['created_at'])) ?></td><td><?= e($r['target_role']) ?></td><td><?= $r['readiness_score'] !== null ? (int) $r['readiness_score'] : '—' ?></td>
        <td><?= $r['github_score'] !== null ? (int) $r['github_score'] : '—' ?></td><td><?= $r['profile_score'] !== null ? (int) $r['profile_score'] : '—' ?></td>
        <td class="small"><?= e($r['provider'] ?: '—') ?></td><td class="small"><?= e($r['status']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>Sign-in history</h2>
  <?php if (!$signins): ?><p class="muted">No sign-ins recorded.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>When (UTC)</th><th>Method</th><th>Device</th><th>IP address</th></tr></thead>
    <tbody><?php foreach ($signins as $s): ?>
      <tr><td class="small nowrap"><?= e($s['created_at']) ?></td><td><?= $s['method'] === 'google' ? '<span class="badge badge-good">Google</span>' : '<span class="badge">Password</span>' ?></td>
        <td class="small"><?= e(device_label($s['user_agent'])) ?></td><td class="small"><code><?= e($s['ip']) ?></code></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
  <p class="hint">Sign-in history is kept for 90 days for security. Learning notes and CV text stay private and are not shown here.</p>
</section>
