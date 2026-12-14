<?php
/** @var array $user @var array $path @var array $stats @var array $modules @var ?array $continue @var array $next
 *  @var string $today @var int $streak @var array $types */
$currentMarked = false;
?>
<div class="page-head">
  <div>
    <h1><?= e($path['title']) ?></h1>
    <p><?= e(nice_date($path['start_date'])) ?> to <?= e(nice_date($path['end_date'])) ?>, <?= (int) $path['hours_per_week'] ?> h/week.
      <?php if ($path['status'] !== 'active'): ?><span class="badge badge-medium"><?= e(ucfirst($path['status'])) ?></span><?php endif; ?></p>
  </div>
  <div class="row no-print">
    <button class="btn btn-ghost btn-sm" type="button" data-open="dlg-reschedule"><?= icon('calendar') ?>Reschedule</button>
    <button class="btn btn-ghost btn-sm" type="button" data-open="dlg-path"><?= icon('settings') ?>Path settings</button>
  </div>
</div>

<section class="panel">
  <?= App\Core\View::partial('partials/readiness', ['base' => $path['baseline_score'], 'now' => $stats['readiness'], 'target' => $path['target_score']]) ?>
  <div class="stats" data-path-stats>
    <div class="stat"><strong data-stat="percent"><?= $stats['percent'] ?>%</strong><span>complete (by hours)</span></div>
    <div class="stat"><strong><span data-stat="tasks_done"><?= $stats['tasks_done'] ?></span>/<span data-stat="tasks_total"><?= $stats['tasks_total'] ?></span></strong><span>tasks done</span></div>
    <div class="stat"><strong><span data-stat="hours_done"><?= e((string) $stats['hours_done']) ?></span> h</strong><span>of <?= e((string) $stats['hours_total']) ?> h</span></div>
    <div class="stat"><strong class="row"><?= icon('flame') ?><span data-stat="streak"><?= $streak ?></span></strong><span>day streak</span></div>
  </div>
</section>

<div class="grid grid-main">
  <ol class="trail">
    <?php foreach ($modules as $m):
        $pctM = $m['progress']['percent'];
        $cls = $pctM >= 100 ? 'complete' : (!$currentMarked ? 'current' : '');
        if ($cls === 'current') { $currentMarked = true; }
        $openFirst = $cls === 'current'; ?>
    <li class="station <?= $cls ?>" id="module-<?= (int) $m['id'] ?>" data-module="<?= (int) $m['id'] ?>">
      <span class="station-dot"><?= $cls === 'complete' ? icon('check') : (int) $m['position'] ?></span>
      <div class="station-head">
        <h2>Month <?= (int) $m['position'] ?>: <?= e($m['title']) ?></h2>
        <span class="row small muted"><span data-module-pct><?= $pctM ?>%</span>
          <button class="icon-btn no-print" type="button" title="Rename month" aria-label="Rename month <?= (int) $m['position'] ?>"
            data-rename='<?= e(json_encode(['action' => '/modules/' . $m['id'], 'title' => $m['title'], 'sub' => (string) $m['goal'], 'subName' => 'goal', 'label' => 'Month'])) ?>'><?= icon('edit') ?></button></span>
      </div>
      <?php if ($m['goal']): ?><p class="station-goal"><?= e($m['goal']) ?></p><?php endif; ?>

      <?php foreach ($m['units'] as $u):
          $pu = $u['progress'];
          $hasOpen = false;
          foreach ($u['tasks'] as $t) { if ($t['status'] !== 'done') { $hasOpen = true; break; } }
          $open = $openFirst && $hasOpen;
          if ($open) { $openFirst = false; } ?>
      <details class="unit" id="unit-<?= (int) $u['id'] ?>" data-unit-box="<?= (int) $u['id'] ?>"<?= $open ? ' open' : '' ?>>
        <summary>
          <span><span class="unit-title">Week <?= (int) $u['position'] ?>: <?= e($u['title']) ?></span></span>
          <span class="unit-meta"><span data-unit-count><?= $pu['tasks_done'] ?>/<?= $pu['tasks_total'] ?></span> done</span>
          <span class="bar<?= $pu['percent'] >= 100 ? ' done' : '' ?>"><span data-progress="<?= $pu['percent'] ?>" data-unit-bar></span></span>
        </summary>
        <div class="unit-body">
          <?php if ($u['focus']): ?><p class="unit-focus"><?= e($u['focus']) ?></p><?php endif; ?>
          <?php foreach ($u['tasks'] as $t): ?>
            <?= App\Core\View::partial('partials/task', ['task' => $t, 'today' => $today, 'editable' => true]) ?>
          <?php endforeach; ?>
          <?php if (!$u['tasks']): ?><p class="muted small">No tasks in this week.</p><?php endif; ?>
          <div class="row no-print">
            <button class="btn btn-ghost btn-sm" type="button" data-add-task="<?= (int) $u['id'] ?>" data-default-due="<?= e((string) ($u['tasks'][count($u['tasks']) - 1]['due_date'] ?? $today)) ?>"><?= icon('plus') ?>Add task</button>
            <button class="link-btn small" type="button"
              data-rename='<?= e(json_encode(['action' => '/units/' . $u['id'], 'title' => $u['title'], 'sub' => (string) $u['focus'], 'subName' => 'focus', 'label' => 'Week'])) ?>'>Rename week</button>
          </div>
        </div>
      </details>
      <?php endforeach; ?>
    </li>
    <?php endforeach; ?>
    <li class="station station-summit <?= $stats['percent'] >= 100 ? 'complete' : '' ?>">
      <span class="station-dot"><?= icon('flag') ?></span>
      <div class="station-head"><h2>Goal: <?= e($path['target_role']) ?></h2></div>
      <p class="station-goal">Finish the path, then run a new analysis to measure how far you've come.</p>
    </li>
  </ol>

  <aside class="stack">
    <?php if ($continue): ?>
    <section class="panel continue" data-continue-id="<?= (int) $continue['id'] ?>">
      <div class="where">Where you left off: month <?= (int) $continue['module_pos'] ?>, week <?= (int) $continue['unit_pos'] ?></div>
      <h3><?= e($continue['title']) ?></h3>
      <?php if ($continue['resources']): ?>
        <div class="resources">
          <?php foreach ($continue['resources'] as $r): ?><a class="res" href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('external') ?><span><?= e($r['title']) ?></span></a><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p class="row"><a class="btn btn-sm" href="#task-<?= (int) $continue['id'] ?>" data-jump="<?= (int) $continue['id'] ?>">Go to task</a></p>
      <?php if ($next): ?>
        <h4 class="small muted">Then</h4>
        <ul class="upnext">
          <?php foreach ($next as $t): ?><li><a href="#task-<?= (int) $t['id'] ?>" data-jump="<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
    <?php elseif ($stats['tasks_total'] > 0): ?>
    <section class="panel">
      <h3>Path complete</h3>
      <p class="muted">Every task is done. Run a new analysis to see your new readiness score.</p>
      <a class="btn btn-block" href="/analyze">Measure my progress</a>
    </section>
    <?php endif; ?>
    <section class="panel-flat small">
      <strong>Tips</strong>
      <ul>
        <li>Tick a task when it's done. Use the play button to mark one as started.</li>
        <li>Everything is editable: titles, hours, dates, notes. Add your own tasks too.</li>
        <li>Behind schedule? Use Reschedule to spread the remaining work from today.</li>
      </ul>
    </section>
  </aside>
</div>

<!-- Edit / add task -->
<dialog id="dlg-task">
  <form method="post" class="dialog-body" data-task-form>
    <?= csrf_field() ?>
    <h2 data-task-form-title>Edit task</h2>
    <div class="field"><label for="t-title">Title</label><input class="input" id="t-title" name="title" required maxlength="200"></div>
    <div class="field"><label for="t-desc">Description</label><textarea class="input" id="t-desc" name="description" maxlength="2000" rows="3"></textarea></div>
    <div class="input-row">
      <div class="field"><label for="t-type">Type</label><select class="input" id="t-type" name="type"><?php foreach ($types as $ty): ?><option><?= e($ty) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="t-hours">Hours</label><input class="input" id="t-hours" name="estimated_hours" type="number" step="0.5" min="0.5" max="100" required></div>
      <div class="field"><label for="t-due">Due date</label><input class="input" id="t-due" name="due_date" type="date"></div>
    </div>
    <div class="field" data-only="edit"><label for="t-unit">Week</label>
      <select class="input" id="t-unit" name="unit_id">
        <?php foreach ($modules as $m): foreach ($m['units'] as $u): ?>
          <option value="<?= (int) $u['id'] ?>">Month <?= (int) $m['position'] ?>, week <?= (int) $u['position'] ?>: <?= e($u['title']) ?></option>
        <?php endforeach; endforeach; ?>
      </select>
    </div>
    <div class="field" data-only="edit"><label for="t-notes">Your notes</label><textarea class="input" id="t-notes" name="notes" maxlength="5000" rows="3" placeholder="What you learned, links, where you got stuck…"></textarea></div>
    <div class="field" data-only="add"><label for="t-link">Resource link (optional)</label><input class="input" id="t-link" name="link" type="url" placeholder="https://…"><span class="hint">Leave empty and we add a free search link for the topic.</span></div>
    <div class="dialog-actions">
      <button class="btn btn-ghost" type="button" data-close>Cancel</button>
      <button class="btn" type="submit">Save task</button>
    </div>
  </form>
  <form method="post" class="dialog-body no-print" data-task-delete data-confirm="Delete this task? This can't be undone.">
    <?= csrf_field() ?><button class="link-btn small text-danger" type="submit">Delete this task</button>
  </form>
</dialog>

<!-- AI coach -->
<dialog id="dlg-coach" aria-labelledby="coach-title">
  <div class="dialog-body">
    <h2 id="coach-title" data-coach-heading>Help with this task</h2>
    <div data-coach-loading class="building"><div class="pulse" aria-hidden="true"></div><p class="muted">Asking your AI coach…</p></div>
    <p class="alert alert-error hidden" data-coach-error role="alert"></p>
    <div data-coach-body class="hidden coach">
      <p data-coach-explain></p>
      <h3>Steps</h3><ol data-coach-steps></ol>
      <p class="panel-flat small"><strong>You're done when:</strong> <span data-coach-done></span></p>
      <h3>Watch out for</h3><ul data-coach-mistakes></ul>
      <h3>Test yourself</h3>
      <p class="hint">Answer from memory first, then reveal. Recalling is what makes it stick.</p>
      <div data-coach-tests></div>
    </div>
    <div class="dialog-actions">
      <button class="link-btn small" type="button" data-coach-refresh hidden>Get a new answer</button>
      <button class="btn" type="button" data-close>Close</button>
    </div>
  </div>
</dialog>

<!-- Rename month / week -->
<dialog id="dlg-rename">
  <form method="post" class="dialog-body" data-rename-form>
    <?= csrf_field() ?>
    <h2 data-rename-heading>Rename</h2>
    <div class="field"><label for="r-title">Title</label><input class="input" id="r-title" name="title" required maxlength="160"></div>
    <div class="field"><label for="r-sub" data-rename-sublabel>Description</label><textarea class="input" id="r-sub" rows="2" maxlength="500"></textarea></div>
    <div class="dialog-actions"><button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn" type="submit">Save</button></div>
  </form>
</dialog>

<!-- Reschedule -->
<dialog id="dlg-reschedule">
  <form method="post" action="/paths/<?= (int) $path['id'] ?>/reschedule" class="dialog-body">
    <?= csrf_field() ?>
    <h2>Reschedule remaining tasks</h2>
    <p class="muted">Spreads every unfinished task over the coming weeks, in order, based on your weekly hours. Finished tasks don't change.</p>
    <div class="input-row">
      <div class="field"><label for="rs-from">Start from</label><input class="input" id="rs-from" name="from_date" type="date" value="<?= e($today) ?>"></div>
      <div class="field"><label for="rs-hours">Hours per week</label><input class="input" id="rs-hours" name="hours_per_week" type="number" min="1" max="80" value="<?= (int) $path['hours_per_week'] ?>"></div>
    </div>
    <div class="dialog-actions"><button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn" type="submit">Reschedule</button></div>
  </form>
</dialog>

<!-- Path settings -->
<dialog id="dlg-path">
  <form method="post" action="/paths/<?= (int) $path['id'] ?>" class="dialog-body">
    <?= csrf_field() ?>
    <h2>Path settings</h2>
    <div class="field"><label for="p-title">Name</label><input class="input" id="p-title" name="title" maxlength="160" value="<?= e($path['title']) ?>"></div>
    <div class="field"><label for="p-status">Status</label>
      <select class="input" id="p-status" name="status">
        <?php foreach (['active' => 'Active (reminders on)', 'paused' => 'Paused', 'archived' => 'Archived'] as $k => $label): ?>
          <option value="<?= $k ?>"<?= $path['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="hint">Making this path active pauses your other paths.</span>
    </div>
    <div class="dialog-actions"><button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn" type="submit">Save</button></div>
  </form>
  <form method="post" action="/paths/<?= (int) $path['id'] ?>/delete" class="dialog-body" data-confirm="Delete this learning path and all its tasks and notes? This can't be undone.">
    <?= csrf_field() ?><button class="link-btn small text-danger" type="submit">Delete this path</button>
  </form>
</dialog>
