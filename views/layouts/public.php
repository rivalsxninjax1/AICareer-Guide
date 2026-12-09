<!doctype html>
<html lang="en">
<head><?= App\Core\View::partial('partials/head', ['title' => $title ?? '']) ?></head>
<body>
<header class="public-nav">
  <a class="brand" href="/"><svg class="brand-mark" aria-hidden="true"><use href="/assets/img/icons.svg#logo"></use></svg><?= e(app_name()) ?></a>
  <div class="row">
    <a href="/login">Sign in</a>
    <?php if (env_bool('REGISTRATION_OPEN', true)): ?><a class="btn btn-sm" href="/register">Create free account</a><?php endif; ?>
  </div>
</header>
<main id="content">
  <?= $content ?>
</main>
<footer class="footer">
  <div class="section">
    <span>© <?= date('Y') ?> <?= e(app_name()) ?></span>
    <span><a href="/privacy">Privacy</a><?php if (env('APP_CONTACT_EMAIL')): ?> · <a href="mailto:<?= e(env('APP_CONTACT_EMAIL')) ?>">Contact</a><?php endif; ?></span>
  </div>
</footer>
</body>
</html>
