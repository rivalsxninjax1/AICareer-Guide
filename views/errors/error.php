<div class="error-page">
  <div>
    <div class="code"><?= e($status) ?></div>
    <h1><?= e($title) ?></h1>
    <?php if (!empty($message)): ?><p class="lead"><?= e($message) ?></p><?php endif; ?>
    <p class="row row-center">
      <a class="btn" href="/dashboard">Go to dashboard</a>
      <a class="btn btn-ghost" href="/">Home</a>
    </p>
    <?php if (!empty($debug)): ?><pre class="debug"><?= e($debug) ?></pre><?php endif; ?>
  </div>
</div>
