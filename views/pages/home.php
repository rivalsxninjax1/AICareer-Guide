<section class="hero">
  <div>
    <h1>Find out how ready you are for your first professional job, then close the gap.</h1>
    <p class="lead">IT, business, finance, marketing, design or engineering. Add your CV and whatever shows your work. You get an honest verdict, a week-by-week plan built from free resources, and concrete steps to get noticed by employers, with progress tracking and reminders.</p>
    <div class="row">
      <?php if (env_bool('REGISTRATION_OPEN', true)): ?><a class="btn" href="/register">Get my verdict</a><?php endif; ?>
      <a class="btn btn-ghost" href="/login">Sign in</a>
    </div>
  </div>

  <div class="demo" aria-label="Example of a learning path">
    <div class="panel-head"><h3>Cybersecurity Analyst path</h3><span class="badge badge-good">Week 6 of 24</span></div>
    <div class="readiness" data-readiness data-base="34" data-now="47" data-target="78">
      <span class="mark" data-pos="34">Start 34</span>
      <div class="track"><div class="target" data-target-zone></div><div class="fill" data-fill></div></div>
      <span class="mark now" data-pos="47">Now 47</span>
      <span class="mark summit" data-pos="78">Goal 78</span>
    </div>
    <ol class="trail">
      <li class="station complete"><span class="station-dot"><?= icon('check') ?></span>
        <div class="station-head"><h2>Networking & Linux basics</h2><span class="small muted">100%</span></div></li>
      <li class="station current"><span class="station-dot">2</span>
        <div class="station-head"><h2>Logs, SIEM and detection</h2><span class="small muted">38%</span></div>
        <div class="task is-progress"><span class="task-check"></span><div><div class="task-title">Investigate a phishing alert on Blue Team Labs</div><div class="task-meta"><span class="badge badge-type">lab</span><span>3 h</span><span>Due Fri</span></div></div><span></span></div>
      </li>
      <li class="station station-summit"><span class="station-dot"><?= icon('flag') ?></span>
        <div class="station-head"><h2>Portfolio & interview prep</h2><span class="small muted">0%</span></div></li>
    </ol>
  </div>
</section>

<section class="section">
  <h2>How it works</h2>
  <ol class="steps">
    <li><h3>Add what you have</h3><p class="muted">Your CV (PDF or Word), LinkedIn export, portfolio, Behance, Kaggle or GitHub. All optional. Files are read in your browser and never uploaded.</p></li>
    <li><h3>Get an honest verdict</h3><p class="muted">A readiness score backed by evidence from your CV, profiles and public work, judged by what your field expects. Then the gaps that matter most.</p></li>
    <li><h3>Follow the path</h3><p class="muted">One click turns the plan into weekly tasks: skills to learn, small fixes to your CV and profiles, and what to post or share each week. Tick them off, edit anything, get reminders.</p></li>
  </ol>
</section>

<section class="section">
  <div class="grid grid-2">
    <div>
      <h2>Only free resources</h2>
      <p class="muted">The AI can only link to trusted free sites (Khan Academy, MIT OpenCourseWare, Coursera and edX audit, HubSpot Academy, freeCodeCamp, Microsoft Learn and more) or to a hand-checked list of courses and labs. Every link is tested before you see it; broken ones become a free search link.</p>
    </div>
    <div>
      <h2>Roles we cover</h2>
      <?php foreach (App\Services\Careers::grouped() as $g): ?>
        <p class="small"><strong><?= e($g['label']) ?>:</strong> <span class="muted"><?= e(implode(', ', $g['roles'])) ?></span></p>
      <?php endforeach; ?>
      <p class="small muted">Not listed? Type your own role in the same fields.</p>
    </div>
  </div>
</section>
