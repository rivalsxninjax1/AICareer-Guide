<?php
/** @var array $user @var ?array $path @var ?array $stats @var array $modules @var ?array $continue @var array $next
 *  @var array $due @var int $streak @var array $activity @var ?array $latest @var array $history @var array $setup */
$first = explode(' ', trim($user['name']))[0];
$today = App\Services\PathService::today($user);
$doneSetup = count(array_filter($setup));
$maxAct = max(1, ...array_column($activity, 'count'));
?>
<div class="page-head">
  <div>
    <h1>Hi <?= e($first) ?></h1>
    <p><?php if ($path && $continue): ?>Your next step is ready below.<?php elseif ($path): ?>You finished your path. Run a new analysis to measure your progress.<?php else: ?>Let's find out where you stand.<?php endif; ?></p>
  </div>
  <a class="btn btn-ghost" href="/analyze"><?= icon('compass') ?>New analysis</a>
</div>

<?php if ($doneSetup < 4): ?>
<section class="panel">
  <div class="panel-head"><h2>Get set up</h2><span class="muted small"><?= $doneSetup ?> of 4 done</span></div>
  <ol class="checklist">
    <?php foreach ([
        ['profile', 'Add your GitHub and LinkedIn/CV', '/profile', 'Add profiles'],
        ['analysis', 'Run your first analysis', '/analyze', 'Analyse'],
        ['path', 'Start a learning path from your report', '/reports', 'Open reports'],
        ['reminders', 'Turn on reminders', '/settings', 'Reminders'],
    ] as [$key, $label, $href, $cta]): ?>
      <li class="<?= $setup[$key] ? 'done' : '' ?>">
        <span class="tick"><?= $setup[$key] ? icon('check') : '' ?></span>
        <span class="what"><?= e($label) ?></span>
        <?php if (!$setup[$key]): ?><a class="btn btn-sm btn-ghost" href="<?= e($href) ?>"><?= e($cta) ?></a><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</section>
<?php endif; ?>

<?php if ($path && $stats): ?>
<div class="grid grid-main">
  <div class="stack">
    <?php if ($continue): ?>
    <section class="panel continue">
      <div class="where">Where you left off: month <?= (int) $continue['module_pos'] ?>, week <?= (int) $continue['unit_pos'] ?> (<?= e($continue['unit_title']) ?>)</div>
      <h3><?= e($continue['title']) ?></h3>
      <?php if ($continue['description']): ?><p class="muted"><?= e($continue['description']) ?></p><?php endif; ?>
      <?php if ($continue['resources']): ?>
      <div class="resources">
        <?php foreach ($continue['resources'] as $r): ?>
          <a class="res" href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('external') ?><span><?= e($r['title']) ?></span></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="row" data-continue-actions>
        <form method="post" action="/tasks/<?= (int) $continue['id'] ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="done"><button class="btn" type="submit"><?= icon('check') ?>Mark done</button></form>
        <a class="btn btn-ghost" href="/paths/<?= (int) $path['id'] ?>#task-<?= (int) $continue['id'] ?>">Open in path</a>
      </div>
    </section>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-head"><h2><?= e($path['title']) ?></h2><a class="small" href="/paths/<?= (int) $path['id'] ?>">View full path</a></div>
      <?= App\Core\View::partial('partials/readiness', ['base' => $path['baseline_score'], 'now' => $stats['readiness'], 'target' => $path['target_score']]) ?>
      <div class="stats">
        <div class="stat"><strong><?= $stats['percent'] ?>%</strong><span>path complete</span></div>
        <div class="stat"><strong><?= $stats['tasks_done'] ?>/<?= $stats['tasks_total'] ?></strong><span>tasks done</span></div>
        <div class="stat"><strong><?= e((string) $stats['hours_done']) ?> h</strong><span>of <?= e((string) $stats['hours_total']) ?> h studied</span></div>
        <div class="stat"><strong><?= e(nice_date($path['end_date'])) ?></strong><span>planned finish</span></div>
      </div>
      <hr>
      <ol class="trail">
        <?php
        $currentMarked = false;
        foreach ($modules as $m):
            $cls = $m['progress']['percent'] >= 100 ? 'complete' : (!$currentMarked ? 'current' : '');
            if ($cls === 'current') { $currentMarked = true; } ?>
          <li class="station <?= $cls ?>">
            <span class="station-dot"><?= $cls === 'complete' ? icon('check') : (int) $m['position'] ?></span>
            <div class="station-head"><h2><?= e($m['title']) ?></h2><span class="small muted"><?= $m['progress']['percent'] ?>%</span></div>
            <div class="bar<?= $m['progress']['percent'] >= 100 ? ' done' : '' ?>"><span data-progress="<?= $m['progress']['percent'] ?>"></span></div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <aside class="stack">
    <section class="panel">
      <div class="panel-head"><h3>This week</h3></div>
      <div class="stats">
        <div class="stat"><strong><?= count($due['today']) ?></strong><span>due today</span></div>
        <div class="stat"><strong class="<?= $due['overdue'] ? 'text-danger' : '' ?>"><?= $due['overdue'] ?></strong><span>overdue</span></div>
        <div class="stat"><strong><?= $due['week'] ?></strong><span>due in 7 days</span></div>
      </div>
      <?php if ($due['overdue'] > 2): ?>
        <form method="post" action="/paths/<?= (int) $path['id'] ?>/reschedule" class="panel-flat small">
          <?= csrf_field() ?><input type="hidden" name="from_date" value="<?= e($today) ?>"><input type="hidden" name="hours_per_week" value="<?= (int) $path['hours_per_week'] ?>">
          <p>Fell behind? That's normal. Move all remaining tasks so they start today.</p>
          <button class="btn btn-sm" type="submit"><?= icon('refresh') ?>Reschedule from today</button>
        </form>
      <?php endif; ?>
      <?php if ($next): ?>
        <h4 class="small muted">Up next</h4>
        <ul class="upnext">
          <?php foreach ($next as $t): ?>
            <li><a href="/paths/<?= (int) $path['id'] ?>#task-<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a><div class="small muted">Due <?= e(nice_date($t['due_date'])) ?></div></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel-head"><h3 class="row"><?= icon('flame') ?><?= $streak ?>-day streak</h3></div>
      <div class="spark" aria-label="Tasks completed per day, last 14 days">
        <?php foreach ($activity as $a): ?>
          <i class="<?= $a['count'] ? 'on' : '' ?><?= $a['date'] === $today ? ' today' : '' ?>" data-height="<?= (int) round($a['count'] / $maxAct * 100) ?>" title="<?= e($a['label']) ?>: <?= (int) $a['count'] ?> done"></i>
        <?php endforeach; ?>
      </div>
      <p class="small muted">Tasks completed per day, last 14 days.</p>
    </section>

    <?php if ($latest): ?>
    <section class="panel">
      <div class="panel-head"><h3>Latest analysis</h3><a class="small" href="/reports/<?= (int) $latest['id'] ?>">Open</a></div>
      <?php if ($latest['status'] === 'ready'): ?>
        <p><strong><?= (int) $latest['readiness_score'] ?>/100</strong> for <?= e($latest['target_role']) ?> <span class="muted">(<?= e($latest['level']) ?>)</span></p>
        <?php if (count($history) > 1): ?>
          <p class="small muted">Score history: <?= e(implode(', ', array_map(static fn ($h) => (string) $h['readiness_score'], $history))) ?></p>
        <?php endif; ?>
      <?php else: ?>
        <p class="muted"><?= $latest['status'] === 'failed' ? 'Didn\'t finish.' : 'Still building…' ?></p>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </aside>
</div>

<?php elseif ($latest && $latest['status'] === 'ready'): ?>
<section class="panel empty">
  <?= icon('route') ?>
  <h2>Your report is ready. Start the learning path?</h2>
  <p class="muted">One click turns your roadmap into dated weekly tasks you can edit and track.</p>
  <a class="btn" href="/reports/<?= (int) $latest['id'] ?>">Review report and start</a>
</section>
<?php else: ?>
<section class="panel empty">
  <?= icon('compass') ?>
  <h2>Run your first analysis</h2>
  <p class="muted">Add your GitHub and LinkedIn/CV, pick a target role, and get an honest verdict with a plan.</p>
  <a class="btn" href="<?= $setup['profile'] ? '/analyze' : '/profile' ?>"><?= $setup['profile'] ? 'Start analysis' : 'Add your profiles' ?></a>
</section>
<?php endif; ?>
