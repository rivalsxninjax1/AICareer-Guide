<?php
/** @var array $user @var array $groups @var array $fields @var array $links @var bool $welcome */
$levels = ['student' => 'Student', 'beginner' => 'Beginner (self-taught or <1 year)', 'junior' => 'Junior (some work/internship)', 'mid' => 'Mid-level (2–5 years)', 'senior' => 'Senior (5+ years)'];
$v = static fn (string $k) => old($k, (string) ($user[$k] ?? ''));
$cvLen = mb_strlen((string) $user['profile_text']);
$liLen = mb_strlen((string) ($user['linkedin_text'] ?? ''));
$labels = App\Services\WebLinks::PLATFORM_LABELS;
?>
<div class="page-head">
  <div>
    <h1>Your profile</h1>
    <p>Everything here is optional except your name. Add what you have: the more real evidence, the more useful your plan.</p>
  </div>
</div>

<?php if ($welcome): ?>
<div class="alert alert-success"><?= icon('info') ?><p>Step 1 of 3: choose your target role and add your CV or any links that show your work. No GitHub or LinkedIn? That's fine: the plan will help you set up what your field needs.</p></div>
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
      <?= App\Core\View::partial('partials/role_picker', ['groups' => $groups, 'fields' => $fields, 'role' => $v('target_role'), 'field' => $v('career_field')]) ?>
      <div class="field">
        <label for="hours_per_week">Hours you can spend per week</label>
        <input class="input input-short" id="hours_per_week" name="hours_per_week" type="number" min="1" max="60" value="<?= e($v('hours_per_week') ?: '8') ?>">
      </div>
    </section>

    <section class="panel">
      <h2 class="row"><?= icon('file') ?> CV / résumé</h2>
      <p class="muted">Choose your CV as a PDF or Word (.docx) file. It is read <strong>on your device</strong>: the file itself is never uploaded or stored. Only the text below is saved, and you can edit it.</p>
      <div class="field">
        <label for="cv_file">CV file</label>
        <input class="input" id="cv_file" type="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" data-doc-input="profile_text" data-status="cv_status">
        <span class="hint" id="cv_status" role="status"></span>
      </div>
      <div class="field">
        <label for="profile_text">CV text</label>
        <textarea class="input" id="profile_text" name="profile_text" maxlength="20000" data-doc-text data-counter="cv_count" placeholder="Your CV text appears here after you choose the file. You can also paste it."><?= e($v('profile_text')) ?></textarea>
        <span class="hint"><span id="cv_count"><?= $cvLen ?></span> / 20,000 characters. Remove anything private you don't want sent to the AI (phone number, address).</span>
      </div>
    </section>

    <section class="panel">
      <h2 class="row"><?= icon('linkedin') ?> LinkedIn <span class="badge">Optional</span></h2>
      <p class="muted">LinkedIn doesn't let other sites read profiles, so a link alone tells us nothing. Use LinkedIn's own export: on your profile, click <strong>Resources</strong> (or <strong>More</strong>), then <strong>Save to PDF</strong>, and choose that file here. No LinkedIn yet? Skip this: your plan will include setting one up if your field uses it.</p>
      <div class="field">
        <label for="linkedin_url">LinkedIn profile link</label>
        <input class="input" id="linkedin_url" name="linkedin_url" placeholder="https://www.linkedin.com/in/your-name" value="<?= e($v('linkedin_url')) ?>">
      </div>
      <div class="field">
        <label for="li_file">LinkedIn "Save to PDF" file</label>
        <input class="input" id="li_file" type="file" accept=".pdf,application/pdf" data-doc-input="linkedin_text" data-status="li_status">
        <span class="hint" id="li_status" role="status"></span>
      </div>
      <div class="field">
        <label for="linkedin_text">LinkedIn profile text</label>
        <textarea class="input" id="linkedin_text" name="linkedin_text" maxlength="20000" data-doc-text data-counter="li_count" placeholder="Appears here after you choose the PDF, or paste your About and Experience sections."><?= e($v('linkedin_text')) ?></textarea>
        <span class="hint"><span id="li_count"><?= $liLen ?></span> / 20,000 characters.</span>
      </div>
    </section>

    <section class="panel">
      <h2 class="row"><?= icon('globe') ?> Portfolio and other links <span class="badge">Optional</span></h2>
      <p class="muted">Anything public that shows your work: a personal website, Behance, Dribbble, Kaggle, Medium, a blog, YouTube, Google Scholar… We read public pages to see what an employer would see.</p>
      <div class="field">
        <label for="portfolio_url">Portfolio or personal website</label>
        <input class="input" id="portfolio_url" name="portfolio_url" placeholder="https://yourname.com" value="<?= e($v('portfolio_url')) ?>" inputmode="url" autocomplete="url">
      </div>
      <fieldset class="field">
        <legend class="label">Other profile links (up to <?= App\Controllers\ProfileController::MAX_LINKS ?>)</legend>
        <div class="stack-sm">
          <?php for ($i = 0; $i < App\Controllers\ProfileController::MAX_LINKS; $i++): $l = $links[$i] ?? null; ?>
            <div class="link-row">
              <input class="input" name="link_url[]" aria-label="Profile link <?= $i + 1 ?>" placeholder="<?= e(['https://www.behance.net/yourname', 'https://www.kaggle.com/yourname', 'https://medium.com/@yourname', '', '', ''][$i]) ?>" value="<?= e($l['url'] ?? '') ?>" inputmode="url">
              <?php if ($l): ?><span class="badge"><?= e($labels[$l['platform']] ?? 'Website') ?></span><?php endif; ?>
            </div>
          <?php endfor; ?>
        </div>
      </fieldset>
    </section>

    <section class="panel">
      <h2 class="row"><?= icon('github') ?> GitHub <span class="badge">Optional</span></h2>
      <p class="muted">Useful if you write code or share data work (IT, data, some engineering). Leave it empty otherwise. It won't count against you.</p>
      <div class="field">
        <label for="github_username">GitHub username or profile URL</label>
        <input class="input" id="github_username" name="github_username" placeholder="e.g. octocat" maxlength="120" value="<?= e($v('github_username')) ?>" autocomplete="off" spellcheck="false">
        <span class="hint">We read public repositories, READMEs and recent activity through GitHub's official API.</span>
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
        <li>Your full CV, including projects and skills</li>
        <li>At least one public place that shows your work</li>
        <li>LinkedIn export, if you have LinkedIn</li>
        <li>An honest experience level</li>
      </ul>
      <p class="muted">Nothing to add yet? You can still run an analysis. It will be based on your role and level, and the plan will start by building these.</p>
    </section>
  </aside>
</form>
