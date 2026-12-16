<?php
/** @var array $user @var array $groups @var array $fields @var array $links @var int $limit @var int $usedToday @var bool $aiReady */
$hasGithub = !empty($user['github_username']);
$hasCv = mb_strlen((string) $user['profile_text']) >= 50;
$hasLi = mb_strlen((string) ($user['linkedin_text'] ?? '')) >= 50;
$linkCount = count($links) + (!empty($user['portfolio_url']) ? 1 : 0) + (!empty($user['linkedin_url']) ? 1 : 0);
$hasLinks = $linkCount > 0;
$left = max(0, $limit - $usedToday);
$items = [
    ['use_cv', 'CV', $hasCv, $hasCv ? number_format(mb_strlen((string) $user['profile_text'])) . ' characters' : '', 'Sections, skills and measurable results.', 'Add your CV'],
    ['use_linkedin', 'LinkedIn', $hasLi, $hasLi ? 'profile export added' : '', 'Headline, About, experience and skills.', 'Add your LinkedIn export'],
    ['use_links', 'Portfolio and links', $hasLinks, $hasLinks ? $linkCount . ' link' . ($linkCount > 1 ? 's' : '') : '', 'Public pages employers would see.', 'Add a portfolio or profile links'],
    ['use_github', 'GitHub', $hasGithub, $hasGithub ? (string) $user['github_username'] : '', 'Repositories, READMEs and activity.', 'Add GitHub (only if your field uses it)'],
];
?>
<div class="page-head">
  <div>
    <h1>New analysis</h1>
    <p>Get an honest verdict and a month-by-month plan: skills to learn, and how to get noticed in your field.</p>
  </div>
</div>

<?php if (!$aiReady): ?>
<div class="alert alert-error"><?= icon('alert') ?><p>The AI service isn't configured on this site yet. The site owner needs to add an API key to the .env file.</p></div>
<?php endif; ?>

<form method="post" action="/analyze" class="grid grid-main" data-analyze-form>
  <?= csrf_field() ?>
  <div class="stack">
    <section class="panel check-list-evidence">
      <h2>What should we look at?</h2>
      <p class="muted small">All optional. Use whatever you have; the plan covers anything missing.</p>
      <?php foreach ($items as [$name, $label, $has, $detail, $what, $add]): ?>
      <label class="check">
        <input type="checkbox" name="<?= e($name) ?>" value="1" <?= $has ? 'checked' : 'disabled' ?>>
        <span><strong><?= e($label) ?></strong><?= $detail !== '' ? ': ' . e($detail) : '' ?><br>
          <span class="hint"><?= $has ? e($what) : 'Not added yet. ' ?><?php if (!$has): ?><a href="/profile"><?= e($add) ?></a><?php endif; ?></span></span>
      </label>
      <?php endforeach; ?>
      <?php if (!$hasCv && !$hasLi && !$hasLinks && !$hasGithub): ?>
        <div class="alert small"><?= icon('info') ?><p>Nothing added yet. You can still go ahead: the verdict will rest on your role and experience level only, and month 1 will start with creating your CV and profiles.</p></div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <h2>Your goal</h2>
      <?= App\Core\View::partial('partials/role_picker', ['groups' => $groups, 'fields' => $fields, 'role' => (string) ($user['target_role'] ?? ''), 'field' => (string) ($user['career_field'] ?? ''), 'required' => true]) ?>
      <fieldset class="field">
        <legend class="label">How many months do you want to plan?</legend>
        <div class="segmented">
          <?php foreach ([1, 2, 3, 4, 6, 9, 12] as $m): ?>
            <input type="radio" id="m<?= $m ?>" name="months" value="<?= $m ?>"<?= $m === 3 ? ' checked' : '' ?>><label for="m<?= $m ?>"><?= $m ?> month<?= $m > 1 ? 's' : '' ?></label>
          <?php endforeach; ?>
        </div>
        <span class="hint">Each month is 4 weeks of tasks. Longer plans take a little longer to build.</span>
      </fieldset>
      <div class="field">
        <label for="hours_per_week">Study hours per week</label>
        <input class="input" id="hours_per_week" name="hours_per_week" type="number" min="1" max="60" value="<?= (int) $user['hours_per_week'] ?>">
        <span class="hint">Be realistic. A plan you can keep beats an ambitious one you drop.</span>
      </div>
    </section>
  </div>
  <aside class="stack">
    <section class="panel">
      <h3>Run analysis</h3>
      <p class="muted small">Takes about 1–3 minutes. You can leave the page; it keeps building and you'll find it under Analyses.</p>
      <button class="btn btn-block" type="submit"<?= (!$aiReady || $left === 0) ? ' disabled' : '' ?>><?= icon('compass') ?>Analyse my profile</button>
      <p class="hint"><?= $left ?> of <?= $limit ?> analyses left in the last 24 hours.</p>
    </section>
    <section class="panel-flat small">
      <strong>How the score works</strong>
      <p class="muted">Your CV, LinkedIn, public pages and GitHub are scored by fixed rules first (the same input always gets the same score). Things your field doesn't use, like GitHub for an accountant, don't count against you. The AI then writes the verdict and plan, and its score can only move 15 points from that evidence.</p>
    </section>
  </aside>
</form>
