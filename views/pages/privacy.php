<section class="section prose">
  <h1>Privacy</h1>
  <p>This note explains what <?= e(app_name()) ?> stores and why, in plain words.</p>
  <h2>What we store</h2>
  <ul>
    <li>Your name, email and a securely hashed password (Argon2id/bcrypt; we can't see your password).</li>
    <li>What you add to your profile: target role, CV text, LinkedIn text and link, portfolio and other profile links, GitHub username. All optional.</li>
    <li>Your analyses, learning paths, task progress and reminder settings.</li>
    <li>For browser notifications: the push address your browser gives us. Remove it any time in Settings.</li>
    <li>If you use <strong>Continue with Google</strong>: your Google name, email address and profile picture link. We never see your Google password.</li>
    <li>Sign-in history (time, IP address, browser) for 90 days, to spot suspicious access. The site admin can see it, along with the public profile details you add (name, target role, GitHub, LinkedIn, portfolio and profile links) and your progress. Your CV text, LinkedIn text and task notes are not shown to the admin.</li>
  </ul>
  <h2>Who sees it</h2>
  <ul>
    <li><strong>GitHub:</strong> we read only public data through GitHub's official API.</li>
    <li><strong>Portfolio and profile links:</strong> when you run an analysis we open the public pages you listed (up to 5), the way any visitor would, and read their text.</li>
    <li><strong>The AI provider:</strong> when you run an analysis, your role, GitHub summary, CV and LinkedIn text, and the text of your public pages are sent to the AI service configured by the site owner (for example Google Gemini, Groq, Anthropic or OpenAI) to write the report. Nothing else is shared.</li>
    <li><strong>Your CV and LinkedIn files</strong> (PDF or Word) are converted to text in your own browser. The files themselves are never uploaded or stored; only the text you save.</li>
    <li>We don't sell data or show ads.</li>
  </ul>
  <h2>Your controls</h2>
  <p>In Settings you can download everything we store about you as a file, or permanently delete your account and all its data.</p>
  <?php if (env('APP_CONTACT_EMAIL')): ?><p>Questions: <a href="mailto:<?= e(env('APP_CONTACT_EMAIL')) ?>"><?= e(env('APP_CONTACT_EMAIL')) ?></a></p><?php endif; ?>
</section>
