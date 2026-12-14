<section class="section prose">
  <h1>Privacy</h1>
  <p>This note explains what <?= e(app_name()) ?> stores and why, in plain words.</p>
  <h2>What we store</h2>
  <ul>
    <li>Your name, email and a securely hashed password (Argon2id/bcrypt; we can't see your password).</li>
    <li>What you add to your profile: GitHub username, LinkedIn URL, target role, and any LinkedIn/CV text you paste or extract.</li>
    <li>Your analyses, learning paths, task progress and reminder settings.</li>
    <li>For browser notifications: the push address your browser gives us. Remove it any time in Settings.</li>
    <li>If you use <strong>Continue with Google</strong>: your Google name, email address and profile picture link. We never see your Google password.</li>
    <li>Sign-in history (time, IP address, browser) for 90 days, to spot suspicious access. The site admin can see it, along with the public profile details you add (name, GitHub, LinkedIn, target role) and your progress. Your CV text and task notes are not shown to the admin.</li>
  </ul>
  <h2>Who sees it</h2>
  <ul>
    <li><strong>GitHub:</strong> we read only public data through GitHub's official API.</li>
    <li><strong>The AI provider:</strong> when you run an analysis, your role, GitHub summary and profile text are sent to the AI service configured by the site owner (for example Groq, Anthropic or OpenAI) to write the report. Nothing else is shared.</li>
    <li><strong>Your LinkedIn PDF</strong> is converted to text in your own browser. The file itself is never uploaded.</li>
    <li>We don't sell data or show ads.</li>
  </ul>
  <h2>Your controls</h2>
  <p>In Settings you can download everything we store about you as a file, or permanently delete your account and all its data.</p>
  <?php if (env('APP_CONTACT_EMAIL')): ?><p>Questions: <a href="mailto:<?= e(env('APP_CONTACT_EMAIL')) ?>"><?= e(env('APP_CONTACT_EMAIL')) ?></a></p><?php endif; ?>
</section>
