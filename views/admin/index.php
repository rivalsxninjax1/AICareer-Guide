<?php /** @var array $stats @var array $providers @var array $errors @var array $users @var array $brokenLinks @var string $q */ ?>
<div class="page-head"><div><h1>Admin</h1><p>Usage, AI health and accounts.</p></div></div>

<section class="panel">
  <div class="stats">
    <div class="stat"><strong><?= $stats['users'] ?></strong><span>users (<?= $stats['new_30d'] ?> new in 30 days)</span></div>
    <div class="stat"><strong><?= $stats['active_paths'] ?></strong><span>active paths</span></div>
    <div class="stat"><strong><?= $stats['reports_24h'] ?></strong><span>analyses, 24 h</span></div>
    <div class="stat"><strong><?= $stats['ai_calls_24h'] ?></strong><span>AI calls, 24 h (<?= $stats['ai_fail_24h'] ?> failed)</span></div>
    <div class="stat"><strong><?= number_format($stats['tokens_24h']) ?></strong><span>tokens, 24 h</span></div>
    <div class="stat"><strong><?= $stats['push_devices'] ?></strong><span>push devices</span></div>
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
    <p class="hint">Change providers in .env (AI_PROVIDER, AI_FALLBACK_PROVIDER). Test from the server with <code>php bin/console ai:test</code>.</p>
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

<section class="panel">
  <div class="panel-head"><h2>Accounts</h2>
    <form method="get" action="/admin" class="row"><label class="sr-only" for="q">Search</label><input class="input" id="q" name="q" value="<?= e($q) ?>" placeholder="Search email or name"><button class="btn btn-ghost btn-sm" type="submit">Search</button></form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>User</th><th>Role</th><th>Analyses</th><th>Last sign-in</th><th>Joined</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['name']) ?><br><span class="small muted"><?= e($u['email']) ?></span></td>
          <td><?= e($u['role']) ?></td>
          <td><?= (int) $u['reports'] ?></td>
          <td class="small"><?= e(time_ago($u['last_login_at'])) ?></td>
          <td class="small"><?= e(nice_date($u['created_at'])) ?></td>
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
