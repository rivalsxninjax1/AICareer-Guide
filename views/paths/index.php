<?php /** @var array $paths */
$statusBadge = ['active' => 'badge-good', 'paused' => 'badge-medium', 'completed' => 'badge-good', 'archived' => ''];
?>
<div class="page-head">
  <div><h1>Learning paths</h1><p>One path is active at a time. Paused paths keep all their progress.</p></div>
  <a class="btn btn-ghost" href="/analyze"><?= icon('compass') ?>New analysis</a>
</div>

<?php if (!$paths): ?>
<section class="panel empty"><?= icon('route') ?><h2>No learning paths yet</h2><p class="muted">Run an analysis, then start a path from its report with one click.</p><a class="btn" href="/analyze">Start analysis</a></section>
<?php else: ?>
<div class="grid grid-2">
  <?php foreach ($paths as $p): $s = $p['stats']; ?>
  <a class="panel path-card" href="/paths/<?= (int) $p['id'] ?>">
    <div class="panel-head"><h2><?= e($p['title']) ?></h2><span class="badge <?= $statusBadge[$p['status']] ?>"><?= e(ucfirst($p['status'])) ?></span></div>
    <div class="bar<?= $s['percent'] >= 100 ? ' done' : '' ?>"><span data-progress="<?= $s['percent'] ?>"></span></div>
    <div class="bar-label"><span><?= $s['percent'] ?>% complete, <?= $s['tasks_done'] ?>/<?= $s['tasks_total'] ?> tasks</span><span>Readiness <?= $s['readiness'] ?></span></div>
    <p class="small muted"><?= e(nice_date($p['start_date'])) ?> to <?= e(nice_date($p['end_date'])) ?><?= $p['last_activity_at'] ? '. Last activity ' . e(time_ago($p['last_activity_at'])) : '' ?></p>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
