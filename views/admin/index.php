<?php /** @var array $stats @var array $providers @var array $errors @var array $users @var array $brokenLinks @var string $q @var array $signins @var int $signins24 @var int $googleUsers */ ?>
<div class="page-head"><div><h1>Admin</h1><p>Who signs in, how the AI is doing, and account controls.</p></div></div>

<section class="panel">
  <div class="stats">
    <div class="stat"><strong><?= $stats['users'] ?></strong><span>users (<?= $stats['new_30d'] ?> new in 30 days)</span></div>
    <div class="stat"><strong><?= $signins24 ?></strong><span>people signed in, 24 h</span></div>
    <div class="stat"><strong><?= $googleUsers ?></strong><span>use Google sign-in</span></div>
    <div class="stat"><strong><?= $stats['active_paths'] ?></strong><span>active paths</span></div>
    <div class="stat"><strong><?= $stats['reports_24h'] ?></strong><span>analyses, 24 h</span></div>
    <div class="stat"><strong><?= $stats['ai_calls_24h'] ?></strong><span>AI calls, 24 h (<?= $stats['ai_fail_24h'] ?> failed)</span></div>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><h2>Recent sign-ins</h2><span class="small muted">Last 25, newest first</span></div>
  <?php if (!$signins): ?><p class="muted">Nobody has signed in yet.</p><?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>User</th><th>Method</th><th>When</th><th>Device</th><th>IP address</th></tr></thead>
      <tbody>
      <?php foreach ($signins as $s): ?>
        <tr>
          <td><div class="user-cell"><?= avatar($s) ?><div><a href="/admin/users/<?= (int) $s['user_id'] ?>"><?= e($s['name']) ?></a><br><span class="small muted"><?= e($s['email']) ?></span></div></div></td>
          <td><?php if ($s['method'] === 'google'): ?><span class="badge badge-good">Google</span><?php else: ?><span class="badge">Password</span><?php endif; ?></td>
          <td class="small nowrap" title="<?= e($s['created_at']) ?> UTC"><?= e(time_ago($s['created_at'])) ?></td>
          <td class="small"><?= e(device_label($s['user_agent'])) ?></td>
          <td class="small"><code><?= e($s['ip']) ?></code></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<section class="panel">
  <div class="panel-head"><h2>Users</h2>
    <form method="get" action="/admin" class="row"><label class="sr-only" for="q">Search</label><input class="input" id="q" name="q" value="<?= e($q) ?>" placeholder="Search name, email or GitHub"><button class="btn btn-ghost btn-sm" type="submit">Search</button></form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>User</th><th>Sign-in</th><th>Target role</th><th>GitHub</th><th>Analyses</th><th>Last seen</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><div class="user-cell"><?= avatar($u) ?><div><a href="/admin/users/<?= (int) $u['id'] ?>"><?= e($u['name']) ?></a><?= $u['role'] === 'admin' ? ' <span class="badge">Admin</span>' : '' ?><br><span class="small muted"><?= e($u['email']) ?><?= $u['email_verified_at'] ? ' ✓' : ' (unverified)' ?></span></div></div></td>
          <td class="small"><?= $u['google_sub'] ? 'Google' : 'Password' ?><br><span class="muted"><?= (int) $u['login_count'] ?> sign-ins</span></td>
          <td class="small"><?= e($u['target_role'] ?: '—') ?></td>
          <td class="small"><?php if ($u['github_username']): ?><a href="https://github.com/<?= e($u['github_username']) ?>" target="_blank" rel="noopener noreferrer"><?= e($u['github_username']) ?></a><?php else: ?>—<?php endif; ?></td>
          <td><?= (int) $u['reports'] ?></td>
          <td class="small nowrap"><?= e(time_ago($u['last_login_at'])) ?></td>
          <td>
            <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/toggle" data-confirm="<?= $u['status'] === 'active' ? 'Disable this account? They will be signed out.' : 'Re-enable this account?' ?>">
              <?= csrf_field() ?><button class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-ghost' : '' ?>" type="submit"><?= $u['status'] === 'active' ? 'Disable' : 'Enable' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<div class="grid grid-2">
  <section class="panel">
    <h2>AI providers</h2>
    <ul class="list-clean">
      <?php foreach ($providers as $p): ?>
        <li class="row spread"><span><strong><?= e($p['name']) ?></strong> <span class="muted">(<?= e($p['role']) ?>)</span><br><span class="small muted"><?= e($p['model']) ?></span></span>
          <span class="badge <?= $p['configured'] ? 'badge-good' : 'badge-high' ?>"><?= $p['configured'] ? 'Configured' : 'Missing key' ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="hint">Change providers in .env. Test from the server with <code>php bin/console ai:test</code>. Tokens used in 24 h: <?= number_format($stats['tokens_24h']) ?>.</p>
  </section>
  <section class="panel">
    <h2>Recent AI errors</h2>
    <?php if (!$errors): ?><p class="muted">None.</p><?php else: ?>
    <ul class="list-clean small">
      <?php foreach ($errors as $er): ?><li><strong><?= e($er['provider']) ?></strong> <span class="muted"><?= e(time_ago($er['created_at'])) ?></span><br><?= e($er['error']) ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>

<?php if ($brokenLinks): ?>
<section class="panel">
  <h2>Resource links that need attention</h2>
  <p class="muted small">From the last <code>php bin/console resources:check</code>. Fix or remove them in database/resources.php, then run resources:sync.</p>
  <ul class="list-clean small"><?php foreach ($brokenLinks as $b): ?><li><strong><?= e($b['slug']) ?></strong> (HTTP <?= (int) $b['last_status'] ?>): <?= e($b['url']) ?></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>
