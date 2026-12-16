# AICareer Guide

Find out how ready you are for your target tech role, then close the gap.

AICareer Guide reads your **real GitHub activity** and your **LinkedIn export or CV**, gives an
honest readiness verdict, and turns it into a **week-by-week learning path made only of free
resources**. You track it like a TryHackMe path: tick tasks, see your readiness bar climb,
pick up where you left off, and get daily browser reminders.

Plain PHP 8.2+ and MySQL/MariaDB. No framework, no Composer packages needed.

## Features
- **Any professional field.** 41 listed roles across IT & data, business, accounting & finance,
  marketing & sales, design, and engineering & architecture, or type your own role and pick its field.
- **Bring what you have, all optional.** CV (PDF or Word, read in the browser, never uploaded),
  LinkedIn "Save to PDF" export or pasted text, a portfolio site, up to 6 profile links
  (Behance, Dribbble, Kaggle, Medium, YouTube, Scholar, a blog…) and GitHub. No evidence at all?
  The plan starts by building it.
- **Evidence-based verdict.** CV and LinkedIn are checked separately for sections, role skills,
  measurable results and links. Public pages are read (safely, see below) for what an employer
  would see. GitHub is analysed through the official API. Everything is scored by fixed rules, and
  evidence a field doesn't use (GitHub for an accountant) is never counted against you.
- **Get noticed, not just trained.** Every report has quick wins (small fixes under 30 minutes),
  concrete profile fixes, and a visibility plan: what to post or publish, where, and how often.
  Every week of the plan includes a small share or networking task, plus the small practical
  steps people forget (update the CV, add the piece to the portfolio, ask for a recommendation).
- **Consistent AI output.** Low temperature, a strict JSON schema, validation of every field,
  and the AI's score is clamped to within ±15 of the evidence score.
- **Free resources only.** The AI links either a curated catalog of 140+ free courses, docs and
  labs (`database/resources.php`) or pages on a list of trusted free sites (Khan Academy, MIT OCW,
  Coursera/edX audit, HubSpot Academy, Microsoft Learn, NPTEL… see `WebLinks::TRUSTED`). Every
  link is checked before it is shown (YouTube via oEmbed, so made-up video ids are caught);
  broken ones are dropped and a free search link is added instead.
- **Safe page reading.** Portfolio pages are fetched with every hop resolved and checked, cURL
  pinned to the checked address, private/loopback/metadata addresses refused, size and time
  limits, and the page text fenced as untrusted data in the AI prompt.
- **Choose the length.** 1–12 months at your weekly hours. Each month has 4 weeks of tasks.
- **One-click learning path.** Months → weeks → tasks with due dates, all editable: rename,
  re-date, change hours, add notes, add your own tasks and links, delete. Reschedule everything
  remaining from today if you fall behind.
- **Progress.** Readiness bar (start → now → goal), completion weighted by hours, per-month and
  per-week bars, "where you left off", "up next", daily streak, 14-day activity chart.
- **AI task coach.** A help button on every task explains it, lists steps, says how you'll
  know you're done, warns about common mistakes, and gives 3 self-test questions with hidden
  answers. Recalling answers (retrieval practice) helps learning far more than re-reading.
- **Study days and calendar.** Pick the days and time you study (a specific "when" plan).
  Reminders only come on those days, and a private calendar link puts study sessions and every
  task due date into Google, Apple or Outlook calendar, kept in sync.
- **Spaced review.** From month 2, each month's review task re-tests an earlier topic.
- **Reminders.** Browser push notifications (Chrome, Edge, Firefox, Safari; iPhone when added
  to the Home Screen) plus optional email, at your local time.
- **Any AI provider.** Google Gemini (native API, works with new `AQ.` keys, answers forced into
  a JSON schema), Groq, xAI Grok, Anthropic Claude, OpenAI, OpenRouter, Ollama, or
  any OpenAI-compatible API, with automatic fallback to a second provider. A `mock` provider lets
  you run everything offline.
- **Security.** Argon2id passwords, CSRF tokens plus Origin checks, strict CSP (no inline
  scripts), session hardening, login/sign-up/AI rate limits, prompt-injection fencing, SSRF
  allow-list for push endpoints, no file uploads (PDFs are read in the browser), per-user access
  checks on every record, password reset with hashed one-time tokens, data export and account deletion.
- **Continue with Google.** One-click sign-up and sign-in (OpenID Connect with PKCE, nonce and
  signature checks). Links to an existing account with the same verified email.
- **Email verification** over Gmail or any SMTP server, plus password reset by email.
- **Admin page** (`/admin`). Who signs in (method, time, device, IP), every user's public profile
  and progress, AI usage and errors, provider status, broken resource links. CV text and notes
  stay private. Admins come from `ADMIN_EMAILS` or `user:admin`.

## Quick start (local)
Requirements: PHP 8.2+ with `pdo_mysql`, `curl`, `mbstring`, `openssl`, `intl`; MySQL 8+ or MariaDB 10.6+.

```bash
cp .env.example .env            # then edit DB_* and your AI key
mysql -u root -e "CREATE DATABASE careerguide CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php bin/console migrate         # creates tables + loads the resource catalog
php -S 127.0.0.1:8080 -t public tests/router.php
```
Open http://127.0.0.1:8080 and set `APP_URL=http://127.0.0.1:8080` in `.env`.
No API key yet? Set `AI_PROVIDER=mock` to try the full flow with demo output.

## Configuration
Everything lives in `.env` (see `.env.example`, every option is commented). The important parts:

```
AI_PROVIDER=gemini              # gemini | groq | xai | anthropic | openai | openrouter | ollama | custom | mock
AI_FALLBACK_PROVIDER=groq       # optional, used if the first one fails
GEMINI_API_KEY=...              # free at aistudio.google.com/apikey ("AQ." keys work)
GEMINI_MODEL=gemini-3-flash-preview
GROQ_API_KEY=...
ANTHROPIC_API_KEY=...           # to use Claude: set AI_PROVIDER=anthropic
GITHUB_TOKEN=...                # strongly recommended (60 → 5,000 GitHub requests/hour)
```
Model names change often. If a provider retires a model, update its `*_MODEL` value.
`php bin/console ai:test` checks your setup.

**Why the roadmap is built in steps:** free tiers limit tokens per minute (Groq: about 8K), which
is less than a multi-month plan needs in one go. The app makes one call for the verdict and
outline, then one per month, showing live progress and waiting out rate limits automatically.

## Commands
```
php bin/console migrate            Create/upgrade tables, sync resource catalog
php bin/console cron               Reminders, background reports, cleanup (run every 15 min)
php bin/console user:admin EMAIL   Make an account admin
php bin/console doctor             Check the server and .env before going live
php bin/console mail:test EMAIL    Send a test email
php bin/console ai:test            Test the configured AI provider
php bin/console resources:check    Check every learning link
php bin/console resources:sync     Reload database/resources.php after editing it
php bin/console push:test EMAIL    Send a test push notification
```

## Deploying
See **[DEPLOY.md](DEPLOY.md)**: free Oracle Cloud VM with a one-command setup script, Netlify DNS
for your subdomain, HTTPS, cron and backups. A free shared-hosting option is also covered, with its limits.

## Project layout
```
public/        Web root (only this folder is served): index.php, assets, service worker
src/Core/      Router, DB, sessions, CSRF, auth, rate limiting, mailer, HTTP client
src/AI/        Provider interface + Groq/OpenAI-compatible, Anthropic and mock providers
src/Services/  GitHub analyzer, profile analyzer, prompts/validation, report builder,
               learning paths, reminders, web push, cron
src/Controllers/  Request handlers        views/  Templates
database/      Migrations, resource catalog, common-password list
deploy/        Nginx, PHP, MariaDB configs; setup, update and backup scripts
tests/         End-to-end test (php tests/e2e.php) and dev-server router
```

## Tests
With the dev server running and `AI_PROVIDER=mock`: `php tests/e2e.php` runs 66 checks covering
sign-up, analysis, path import, task editing, the coach, calendar feed, study-day reminders, push,
access control, CSRF, XSS and rate limits against a real database. `tests/google_e2e.php` (31) and
`tests/universal_e2e.php` (47: non-IT roles, custom roles, CV/LinkedIn/portfolio evidence, link
checking, self-marketing tasks, SSRF protection) have their setup at the top of each file.

## Honest limitations
- LinkedIn has no public API for reading profiles and blocks scraping, so the app uses LinkedIn's
  own **Save to PDF** export (or a CV) instead of a profile URL.
- AI advice can still be wrong. Scores are anchored to evidence, and all links come from the
  catalog, but treat the plan as guidance and edit it freely.
- Web Push needs HTTPS and, on iPhone/iPad, the site added to the Home Screen.

## License
Choose a license for your code (MIT is common). Bundled third-party files: Atkinson Hyperlegible font (SIL OFL), pdf.js (Apache 2.0).
