<?php
use App\Core\Auth;
use App\Core\Request;

$me = Auth::user();
$here = Request::path();
$nav = [
    ['/dashboard', 'Dashboard', 'home'],
    ['/analyze', 'New analysis', 'compass'],
    ['/reports', 'Analyses', 'report'],
    ['/paths', 'Learning paths', 'route'],
    ['/profile', 'Profile', 'user'],
    ['/settings', 'Settings', 'settings'],
];
if (Auth::isAdmin()) {
    $nav[] = ['/admin', 'Admin', 'shield'];
}
$isActive = static fn (string $href): bool => $here === $href || ($href !== '/dashboard' && str_starts_with($here, $href . '/'));
?>
<!doctype html>
<html lang="en">
<head><?= App\Core\View::partial('partials/head', ['title' => $title ?? '']) ?></head>
<body data-user="1">
<a class="skip" href="#content">Skip to content</a>
<div class="shell">
  <header class="topbar">
    <a class="brand" href="/dashboard"><svg class="brand-mark" aria-hidden="true"><use href="/assets/img/icons.svg#logo"></use></svg><?= e(app_name()) ?></a>
    <button class="icon-btn" type="button" data-toggle-nav aria-controls="sidebar" aria-expanded="false" aria-label="Open menu"><?= icon('menu') ?></button>
  </header>

  <nav class="sidebar" id="sidebar" aria-label="Main">
    <a class="brand" href="/dashboard"><svg class="brand-mark" aria-hidden="true"><use href="/assets/img/icons.svg#logo"></use></svg><?= e(app_name()) ?></a>
    <div class="nav">
      <?php foreach ($nav as [$href, $label, $ico]): ?>
        <a href="<?= e($href) ?>"<?= ($isActive($href) || ($href === '/reports' && str_starts_with($here, '/reports'))) ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="nav nav-sep">
      <button type="button" data-theme-toggle><?= icon('moon') ?><span>Dark mode</span></button>
      <form method="post" action="/logout"><?= csrf_field() ?><button type="submit"><?= icon('logout') ?>Sign out</button></form>
      <div class="nav-user" title="<?= e($me['email'] ?? '') ?>"><?= e($me['email'] ?? '') ?></div>
    </div>
  </nav>

  <main class="main" id="content" tabindex="-1">
    <div class="container">
      <?= App\Core\View::partial('partials/flash') ?>
      <?= $content ?>
    </div>
  </main>
</div>
</body>
</html>
