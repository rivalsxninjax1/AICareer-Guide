<!doctype html>
<html lang="en">
<head><?= App\Core\View::partial('partials/head', ['title' => $title ?? '']) ?></head>
<body>
<div class="auth">
  <aside class="auth-side" aria-hidden="true">
    <a class="brand" href="/"><svg class="brand-mark"><use href="/assets/img/icons.svg#logo"></use></svg><?= e(app_name()) ?></a>
    <blockquote>Know where you stand. Know what to do this week. Watch the gap close.</blockquote>
    <svg class="contour" viewBox="0 0 400 400" fill="none" stroke="currentColor" stroke-width="2">
      <path d="M40 300c60-40 80-120 160-130s130 40 170 10"/><path d="M30 330c70-50 100-130 180-140s140 50 180 20"/><path d="M60 270c50-30 70-100 140-110s110 30 150 5"/><path d="M90 240c40-25 60-80 115-88s90 22 120 2"/><path d="M125 210c30-18 45-58 88-64s68 16 92 0"/><circle cx="300" cy="140" r="6" fill="currentColor"/>
    </svg>
    <p class="small">Free and open source. Your data stays yours.</p>
  </aside>
  <main class="auth-main" id="content">
    <div class="auth-card">
      <?= App\Core\View::partial('partials/flash') ?>
      <?= $content ?>
    </div>
  </main>
</div>
</body>
</html>
