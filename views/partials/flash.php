<?php
foreach (['success' => 'check', 'error' => 'alert', 'info' => 'info'] as $type => $ico):
    $msg = flash($type);
    if ($msg): ?>
<div class="alert alert-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
  <?= icon($ico) ?><p><?= e($msg) ?></p>
</div>
<?php endif;
endforeach;
