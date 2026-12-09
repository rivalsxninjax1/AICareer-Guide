<?php
/** @var array $user @var array $roles @var int $limit @var int $usedToday @var bool $aiReady */
$hasGithub = !empty($user['github_username']);
$hasText = mb_strlen((string) $user['profile_text']) >= 50;
$left = max(0, $limit - $usedToday);
?>
<div class="page-head">
  <div>
    <h1>New analysis</h1>
    <p>Get an honest verdict and a month-by-month plan for your target role.</p>
  </div>
</div>

<?php if (!$aiReady): ?>
<div class="alert alert-error"><?= icon('alert') ?><p>The AI service isn't configured on this site yet. The site owner needs to add an API key to the .env file.</p></div>
<?php endif; ?>

<form method="post" action="/analyze" class="grid grid-main" data-analyze-form>
  <?= csrf_field() ?>
  <div class="stack">
    <section class="panel">
      <h2>What should we analyse?</h2>
      <label class="check">
        <input type="checkbox" name="use_github" value="1" <?= $hasGithub ? 'checked' : 'disabled' ?>>
        <span><strong>GitHub</strong><?= $hasGithub ? ': ' . e($user['github_username']) : '' ?><br>
          <span class="hint"><?= $hasGithub ? 'Public repositories, READMEs and recent activity.' : 'Not added yet. ' ?><?php if (!$hasGithub): ?><a href="/profile">Add your GitHub</a><?php endif; ?></span></span>
      </label>
      <label class="check">
        <input type="checkbox" name="use_profile" value="1" <?= $hasText ? 'checked' : 'disabled' ?>>
        <span><strong>LinkedIn / CV</strong><?= $hasText ? ': ' . number_format(mb_strlen((string) $user['profile_text'])) . ' characters' : '' ?><br>
          <span class="hint"><?= $hasText ? 'Sections, skills and measurable results.' : 'Not added yet. ' ?><?php if (!$hasText): ?><a href="/profile">Add your LinkedIn PDF or CV</a><?php endif; ?></span></span>
      </label>
    </section>

    <section class="panel">
      <h2>Your goal</h2>
      <div class="field">
        <label for="target_role">Target role</label>
        <select class="input" id="target_role" name="target_role" required>
          <option value="">Choose a role…</option>
          <?php foreach ($roles as $r): ?><option<?= ($user['target_role'] ?? '') === $r ? ' selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
        </select>
      </div>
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
      <button class="btn btn-block" type="submit"<?= (!$aiReady || $left === 0 || (!$hasGithub && !$hasText)) ? ' disabled' : '' ?>><?= icon('compass') ?>Analyse my profile</button>
      <p class="hint"><?= $left ?> of <?= $limit ?> analyses left in the last 24 hours.</p>
    </section>
    <section class="panel-flat small">
      <strong>How the score works</strong>
      <p class="muted">Your GitHub and profile are scored by fixed rules first (the same input always gets the same score). The AI then writes the verdict and plan, and its score can only move 15 points from that evidence.</p>
    </section>
  </aside>
</form>
