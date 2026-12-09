<section class="hero">
  <div>
    <h1>Find out how ready you are for your first tech job, then close the gap.</h1>
    <p class="lead">Connect your GitHub and LinkedIn. You get an honest verdict based on your real work, and a week-by-week learning path built only from free resources, with progress tracking and reminders.</p>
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
    <li><h3>Add your real profiles</h3><p class="muted">Your GitHub username, and your LinkedIn PDF export or CV. We read public GitHub data through GitHub's official API. Your PDF is read in your browser and never uploaded.</p></li>
    <li><h3>Get an honest verdict</h3><p class="muted">A readiness score backed by evidence: repos, READMEs, activity, skills on your profile. Then the gaps that matter most for your target role.</p></li>
    <li><h3>Follow the path</h3><p class="muted">One click turns the plan into weekly tasks with free resources. Tick them off, edit anything, get reminders, and watch your readiness climb.</p></li>
  </ol>
</section>

<section class="section">
  <div class="grid grid-2">
    <div>
      <h2>Only free resources</h2>
      <p class="muted">The AI can't invent links. It picks from a checked list of free courses, docs and labs: CS50, freeCodeCamp, The Odin Project, TryHackMe's free rooms, PortSwigger Academy, Kaggle Learn and more. When nothing fits, you get a free search link instead.</p>
    </div>
    <div>
      <h2>Roles we cover</h2>
      <p class="muted"><?= e(implode(', ', $roles)) ?>.</p>
    </div>
  </div>
</section>
