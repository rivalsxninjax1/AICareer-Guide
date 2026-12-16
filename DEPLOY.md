# Deploying to a subdomain (free)

Your portfolio stays on Netlify. This app runs on a separate free server, and a DNS record
points a subdomain such as `career.yourdomain.com` at it. Netlify can't run PHP, so the
app can't live on Netlify itself.

| Option | Cost | Push reminders | Notes |
|---|---|---|---|
| **A. Oracle Cloud Always Free VM** (recommended) | Free (card needed for sign-up verification) | ✅ full | Real server: cron, HTTPS, full control |
| B. Free shared PHP hosting (InfinityFree etc.) | Free | ⚠️ only while the site is open | No cron; non-browser requests are blocked by the host |
| C. Any cheap VPS (Hetzner, DigitalOcean…) | ~$4–6/month | ✅ full | Same steps as A |

> **Oracle caveat:** Oracle can reclaim Always Free VMs it considers idle (very low CPU use
> over 7 days). If you get a warning email, log in and check the instance. Keep backups.

---

## A. Oracle Cloud Always Free (Ubuntu 24.04)

### 1. Create the VM
1. Sign up at oracle.com/cloud/free and pick a **home region** close to Nepal (e.g. Mumbai or Hyderabad).
2. **Compute → Instances → Create instance**
   - Image: **Canonical Ubuntu 24.04**
   - Shape: **VM.Standard.A1.Flex** (1 OCPU, 6 GB) or **VM.Standard.E2.1.Micro**, both Always Free
   - Networking: if the public IPv4 switch is greyed out, first run **Networking → VCN Wizard →
     Create VCN with Internet Connectivity**, then pick that VCN and its **public** subnet.
   - Add your SSH public key, then create it.
   - **"Out of capacity"** is common on free accounts: try the other shape, another availability
     domain, or retry later (early morning in Asia often works). Upgrading to Pay As You Go fixes
     it but needs a card and a temporary verification hold.
3. Open the web ports: **Networking → Virtual cloud networks → your VCN → Security Lists →
   Default Security List → Add Ingress Rules**: source `0.0.0.0/0`, TCP, destination ports `80,443`.
4. Copy the instance's **public IP address**.

### 2. Point the subdomain at it (Netlify DNS)
If your domain's nameservers are Netlify's (you manage DNS in Netlify):
1. Netlify → **Domains** → your domain → **DNS records** → **Add new record**
2. Type **A**, Name **career**, Value **your VM's public IP**, save.

If your DNS is at your registrar (Namecheap, Cloudflare, mos.com.np…), add the same **A record**
there. Wait until `ping career.yourdomain.com` shows the VM's IP (minutes to a few hours).

### 3. Put the code on GitHub
Push this project to your repository (`.env` is git-ignored, so the API key never leaves your server).

### 4. Run the setup script on the VM
```bash
ssh ubuntu@YOUR_VM_IP
git clone https://github.com/rivalsxninjax1/AICareer-Guide.git /tmp/cg
sudo DOMAIN=career.yourdomain.com EMAIL=you@example.com \
     REPO=https://github.com/rivalsxninjax1/AICareer-Guide.git \
     bash /tmp/cg/deploy/setup-ubuntu.sh
```
It installs Nginx, PHP 8.3, MariaDB, adds swap, opens the firewall (Oracle's Ubuntu images
block ports 80/443 in iptables by default), creates the database with a random password,
writes `.env`, runs migrations, sets up HTTPS with Let's Encrypt, and adds the cron jobs
(reminders every 15 minutes, nightly backup).

If HTTPS fails (DNS not pointing yet, or ports closed), the script says so and prints the one
`certbot` command to re-run later. Everything else is already installed.

### 5. Add your keys and test
The script already set `ADMIN_EMAILS`, `MAIL_USERNAME` and `MAIL_FROM_ADDRESS` to the `EMAIL` you passed.
```bash
sudo nano /var/www/aicareer-guide/.env      # GEMINI_API_KEY, MAIL_DRIVER=smtp + MAIL_PASSWORD, GOOGLE_*, VAPID_*
sudo systemctl reload php8.3-fpm
cd /var/www/aicareer-guide
sudo -u www-data php bin/console doctor      # lists anything still missing
sudo -u www-data php bin/console ai:test     # checks the AI key
sudo -u www-data php bin/console mail:test you@gmail.com
sudo -u www-data php bin/console resources:check   # checks every learning link
```
Open `https://career.yourdomain.com` and sign up with the `EMAIL` address; once it is verified
(or you use Google) it becomes admin automatically. The admin page is `/admin`. Manual way:
```bash
sudo -u www-data php bin/console user:admin you@example.com
```

### 6. Updating later
```bash
sudo bash /var/www/aicareer-guide/deploy/update.sh
```

### Optional: link it from your portfolio
Add a link or project card on your Netlify portfolio pointing to `https://career.yourdomain.com`.

---

## B. Free shared hosting (InfinityFree or similar cPanel host)

Works, with limits. These hosts block requests that don't come from a browser, and they have
no cron. So **scheduled push reminders can't run**. Reminders still appear as notifications
when you open the site.

1. Create the account and a MySQL database in the control panel; note host, name, user, password.
2. Add your subdomain in the control panel (they'll give you a CNAME or IP to add as a DNS
   record in Netlify, same as step A2).
3. Upload the whole project into the site folder (`htdocs/`). If the panel lets you set the
   document root, point it at `public/`. If not, the root `.htaccess` included in the project
   routes traffic into `public/` and blocks access to everything else.
4. Copy `.env.example` to `.env` and fill in: `APP_URL`, `DB_*`, `AI_PROVIDER=gemini`, `GEMINI_API_KEY`, and set
   `CRON_MODE=web` and `AUTO_MIGRATE=true`.
5. Open `https://your-subdomain/` once. With `AUTO_MIGRATE=true`, the app creates its tables
   and loads the resource catalog by itself (and again after each update).
6. Make yourself admin: in phpMyAdmin run `UPDATE users SET role='admin' WHERE email='you@example.com';`

> If anything above isn't possible on your host, use option A; it's free too and far more capable.

---

## Email (verification, password reset, email reminders)
The simplest free option is your Gmail account (up to 500 emails a day):
1. Turn on **2-Step Verification**: myaccount.google.com/security
2. Create an **app password**: myaccount.google.com/apppasswords (name it "AICareer Guide").
3. In `.env`:
```
MAIL_DRIVER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=you@gmail.com
MAIL_PASSWORD=abcd efgh ijkl mnop     # the app password (spaces are fine)
MAIL_FROM_ADDRESS=you@gmail.com
REQUIRE_EMAIL_VERIFICATION=true
```
4. Test: `php bin/console mail:test you@gmail.com`

For more volume, Brevo's free plan (300 emails/day) works the same way with its SMTP details.

## Continue with Google (optional)
1. console.cloud.google.com → new project → **Google Auth Platform** → Get started: app name,
   support email, audience **External**.
2. **Audience → Test users**: add your Gmail. While the app is in *Testing*, only test users can
   sign in; click **Publish app** when you want everyone to.
3. **Clients → Create client → Web application**, authorized redirect URIs:
   `https://career.yourdomain.com/auth/google/callback` (and `http://127.0.0.1:8080/auth/google/callback`
   for local testing — always open the local site at 127.0.0.1, not localhost).
4. Put the ID and secret in `.env` as `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET`, reload PHP.
   `bin/console doctor` prints the exact redirect URI the app expects.

The app uses a server-side "Continue with Google" button rather than the One Tap popup, so no
Google script runs on your pages and the strict Content Security Policy stays intact.

## Admin page
`https://career.yourdomain.com/admin` (also in the sidebar for admins). Shows recent sign-ins with
method, device and IP, every user's public profile and progress, AI usage and errors. Sign-in
history is kept 90 days. Non-admins get 403.

## Security checklist after deploying
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL` starts with `https://`
- [ ] `https://career.yourdomain.com/.env` returns 404
- [ ] `sudo -u www-data php bin/console doctor` says **Ready**
- [ ] `php bin/console ai:test` and `mail:test` work
- [ ] Create your account first, then set `REGISTRATION_OPEN=false` if you want it private
- [ ] Copy `/var/backups/aicareer-guide/` off the server now and then
