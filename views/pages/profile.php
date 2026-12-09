<?php
/** @var array $user @var array $roles @var bool $welcome */
$levels = ['student' => 'Student', 'beginner' => 'Beginner (self-taught or <1 year)', 'junior' => 'Junior (some work/internship)', 'mid' => 'Mid-level (2–5 years)', 'senior' => 'Senior (5+ years)'];
$v = static fn (string $k) => old($k, (string) ($user[$k] ?? ''));
$textLen = mb_strlen((string) $user['profile_text']);
?>
<div class="page-head">
  <div>
    <h1>Your profile</h1>
    <p>The analysis only uses what you add here. The more real evidence, the more accurate your verdict.</p>
  </div>
</div>

<?php if ($welcome): ?>
<div class="alert alert-success"><?= icon('info') ?><p>Step 1 of 3: add your GitHub username and your LinkedIn PDF or CV, then run your first analysis.</p></div>
<?php endif; ?>

<form method="post" action="/profile" class="grid grid-main" data-profile-form>
  <?= csrf_field() ?>
  <div class="stack">
    <section class="panel">
      <h2>About you</h2>
      <div class="input-row">
        <div class="field">
          <label for="name">Name</label>
          <input class="input" id="name" name="name" required maxlength="100" value="<?= e($v('name')) ?>">
        </div>
        <div class="field">
          <label for="experience_level">Experience</label>
          <select class="input" id="experience_level" name="experience_level">
            <?php foreach ($levels as $k => $label): ?><option value="<?= e($k) ?>"<?= $v('experience_level') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="input-row">
        <div class="field">
          <label for="target_role">Role you're aiming for</label>
          <select class="input" id="target_role" name="target_role">
            <option value="">Choose a role…</option>
            <?php foreach ($roles as $r): ?><option<?= $v('target_role') === $r ? ' selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="hours_per_week">Hours you can study per week</label>
          <input class="input" id="hours_per_week" name="hours_per_week" type="number" min="1" max="60" value="<?= e($v('hours_per_week') ?: '8') ?>">
        </div>
      </div>
    </section>

    <section class="panel">
      <h2 class="row"><?= icon('github') ?> GitHub</h2>
      <div class="field">
        <label for="github_username">GitHub username or profile URL</label>
        <input class="input" id="github_username" name="github_username" placeholder="e.g. octocat" maxlength="120" value="<?= e($v('github_username')) ?>" autocomplete="off" spellcheck="false">
        <span class="hint">We read your public repositories, READMEs and recent activity through GitHub's official API.</span>
      </div>
    </section>

    <section class="panel">
      <h2 class="row"><?= icon('linkedin') ?> LinkedIn or CV</h2>
      <p class="muted">LinkedIn doesn't let other sites read profiles, so we use LinkedIn's own export instead. On your LinkedIn profile, open <strong>Resources</strong> (or the <strong>More</strong> button), choose <strong>Save to PDF</strong>, then load that file here. A CV PDF works too.</p>
      <div class="field">
        <label for="pdf">Load a PDF (read in your browser, never uploaded)</label>
        <input class="input" id="pdf" type="file" accept="application/pdf" data-pdf-input>
        <span class="hint" data-pdf-status role="status"></span>
      </div>
      <div class="field">
        <label for="linkedin_url">LinkedIn profile URL (optional)</label>
        <input class="input" id="linkedin_url" name="linkedin_url" placeholder="https://www.linkedin.com/in/your-name" value="<?= e($v('linkedin_url')) ?>">
      </div>
      <div class="field">
        <label for="profile_text">Profile text</label>
        <textarea class="input" id="profile_text" name="profile_text" maxlength="20000" data-profile-text placeholder="Your LinkedIn export or CV text appears here. You can also paste it, then edit anything."><?= e($v('profile_text')) ?></textarea>
        <span class="hint"><span data-char-count><?= $textLen ?></span> / 20,000 characters. Remove anything private you don't want sent to the AI (phone, address).</span>
      </div>
    </section>
  </div>

  <aside class="stack">
    <section class="panel">
      <h3>Save</h3>
      <p class="muted small">Saved details are used for every new analysis. Past analyses don't change.</p>
      <button class="btn btn-block" type="submit">Save profile</button>
      <button class="btn btn-ghost btn-block" type="submit" name="next" value="analyze"><?= icon('compass') ?>Save and analyse</button>
    </section>
    <section class="panel-flat small">
      <strong>What makes a strong verdict</strong>
      <ul>
        <li>GitHub with your own projects, not only forks</li>
        <li>Full LinkedIn export or CV, including projects and skills</li>
        <li>An honest experience level</li>
      </ul>
    </section>
  </aside>
</form>
