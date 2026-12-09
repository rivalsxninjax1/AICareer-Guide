Hi <?= $user['name'] ?>,

<?= $msg['title'] ?>

<?= $msg['body'] ?>


Continue: <?= app_url($msg['url']) ?>


You get this because email reminders are on. Turn them off in Settings: <?= app_url('/settings') ?>
