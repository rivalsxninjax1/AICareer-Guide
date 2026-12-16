<?php
/**
 * One task row.
 * @var array $task  (with 'resources')
 * @var string $today
 * @var bool $editable
 */
$editable = $editable ?? false;
$state = $task['status'] === 'done' ? 'is-done' : ($task['status'] === 'in_progress' ? 'is-progress' : '');
$overdue = $task['status'] !== 'done' && $task['due_date'] && $task['due_date'] < $today;
$next = $task['status'] === 'done' ? 'todo' : 'done';
?>
<div class="task <?= $state ?>" id="task-<?= (int) $task['id'] ?>" data-task="<?= (int) $task['id'] ?>" data-unit="<?= (int) $task['unit_id'] ?>">
  <form method="post" action="/tasks/<?= (int) $task['id'] ?>/status" data-task-toggle>
    <?= csrf_field() ?>
    <input type="hidden" name="status" value="<?= e($next) ?>">
    <button class="task-check" type="submit" aria-pressed="<?= $task['status'] === 'done' ? 'true' : 'false' ?>"
            aria-label="<?= $task['status'] === 'done' ? 'Mark as not done' : 'Mark as done' ?>: <?= e($task['title']) ?>"><?= icon('check') ?></button>
  </form>
  <div>
    <div class="task-title"><?= e($task['title']) ?></div>
    <div class="task-meta">
      <span class="badge badge-type" data-type="<?= e($task['type']) ?>"><?= e($task['type']) ?></span>
      <span><?= icon('clock', 'icon icon-xs') ?> <?= e(rtrim(rtrim(number_format((float) $task['estimated_hours'], 1), '0'), '.')) ?> h</span>
      <?php if ($task['due_date']): ?>
        <span class="<?= $overdue ? 'overdue' : '' ?>"><?= $overdue ? 'Overdue: ' : 'Due ' ?><?= e(nice_date($task['due_date'])) ?></span>
      <?php endif; ?>
      <?php if ($task['status'] === 'in_progress'): ?><span class="badge badge-low">In progress</span><?php endif; ?>
      <?php if (!empty($task['is_custom'])): ?><span class="badge">Your task</span><?php endif; ?>
    </div>
    <?php if (!empty($task['description'])): ?><p class="task-desc"><?= e($task['description']) ?></p><?php endif; ?>
    <?php if (!empty($task['resources'])): ?>
      <div class="resources">
        <?php foreach ($task['resources'] as $r):
            $isSearch = $r['resource_id'] === null && in_array($r['provider'], ['YouTube search', 'Web search'], true); ?>
          <a class="res<?= $isSearch ? ' res-search' : '' ?>" href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($r['provider']) ?>">
            <?= icon($isSearch ? 'search' : 'external') ?><span><?= e($r['title']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($task['notes'])): ?><div class="task-notes"><?= e($task['notes']) ?></div><?php endif; ?>
  </div>
  <div class="task-actions">
    <?php if ($editable): ?>
      <?php if ($task['status'] === 'todo'): ?>
      <form method="post" action="/tasks/<?= (int) $task['id'] ?>/status" data-task-toggle>
        <?= csrf_field() ?><input type="hidden" name="status" value="in_progress">
        <button class="icon-btn" type="submit" title="Start this task" aria-label="Start: <?= e($task['title']) ?>"><?= icon('play') ?></button>
      </form>
      <?php endif; ?>
      <button class="icon-btn" type="button" title="Help me with this task" aria-label="Get help with: <?= e($task['title']) ?>"
        data-coach="<?= (int) $task['id'] ?>" data-coach-title="<?= e($task['title']) ?>"><?= icon('help') ?></button>
      <button class="icon-btn" type="button" title="Edit task" aria-label="Edit: <?= e($task['title']) ?>"
        data-edit-task='<?= e(json_encode([
            'id' => (int) $task['id'], 'unit_id' => (int) $task['unit_id'], 'title' => $task['title'], 'description' => (string) $task['description'], 'type' => $task['type'],
            'estimated_hours' => (float) $task['estimated_hours'], 'due_date' => (string) $task['due_date'], 'notes' => (string) $task['notes'],
        ], JSON_UNESCAPED_UNICODE)) ?>'><?= icon('edit') ?></button>
    <?php endif; ?>
  </div>
</div>
