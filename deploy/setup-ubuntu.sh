#!/usr/bin/env bash
# One-time server setup for Ubuntu 24.04 (Oracle Cloud Always Free, or any VPS).
#
#   sudo DOMAIN=career.yourdomain.com EMAIL=you@example.com \
#        REPO=https://github.com/rivalsxninjax1/AICareer-Guide.git bash setup-ubuntu.sh
#
# Point your subdomain's DNS A record at this server BEFORE running (needed for HTTPS).
set -euo pipefail

: "${DOMAIN:?Set DOMAIN, e.g. career.yourdomain.com}"
: "${EMAIL:?Set EMAIL for certificate notices}"
: "${REPO:?Set REPO to your git repository URL}"
APP_DIR=/var/www/aicareer-guide
DB_NAME=careerguide
DB_USER=careerguide
DB_PASS="$(openssl rand -hex 24)"

echo "==> Packages"
apt-get update -y
DEBIAN_FRONTEND=noninteractive apt-get install -y nginx mariadb-server git unzip curl \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-curl php8.3-mbstring php8.3-intl php8.3-xml \
  certbot python3-certbot-nginx iptables-persistent

echo "==> Swap (1 GB VMs need it)"
if ! swapon --show | grep -q swapfile; then
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

echo "==> Firewall: Oracle's Ubuntu images block 80/443 in iptables by default"
iptables -C INPUT -p tcp --dport 80 -j ACCEPT 2>/dev/null || iptables -I INPUT 5 -p tcp --dport 80 -m state --state NEW -j ACCEPT
iptables -C INPUT -p tcp --dport 443 -j ACCEPT 2>/dev/null || iptables -I INPUT 5 -p tcp --dport 443 -m state --state NEW -j ACCEPT
netfilter-persistent save
echo "    Also open ports 80 and 443 in the VCN Security List in the Oracle console."

echo "==> Database"
cp "$(dirname "$0")/mariadb-lowmem.cnf" /etc/mysql/mariadb.conf.d/99-lowmem.cnf 2>/dev/null || true
systemctl restart mariadb
mariadb -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;"

echo "==> Code"
if [ ! -d "$APP_DIR/.git" ]; then git clone "$REPO" "$APP_DIR"; fi
cd "$APP_DIR"
if [ ! -f .env ]; then
  cp .env.example .env
  sed -i "s|^APP_URL=.*|APP_URL=https://$DOMAIN|; s|^APP_KEY=.*|APP_KEY=$(openssl rand -hex 32)|; s|^APP_CONTACT_EMAIL=.*|APP_CONTACT_EMAIL=$EMAIL|; s|^ADMIN_EMAILS=.*|ADMIN_EMAILS=$EMAIL|; s|^MAIL_USERNAME=.*|MAIL_USERNAME=$EMAIL|; s|^MAIL_FROM_ADDRESS=.*|MAIL_FROM_ADDRESS=$EMAIL|" .env
  sed -i "s|^DB_NAME=.*|DB_NAME=$DB_NAME|; s|^DB_USER=.*|DB_USER=$DB_USER|; s|^DB_PASS=.*|DB_PASS=$DB_PASS|" .env
  echo "    Created .env — add your GEMINI_API_KEY (and GITHUB_TOKEN) to $APP_DIR/.env"
fi
chown -R root:www-data "$APP_DIR"
chmod -R u=rwX,g=rX,o= "$APP_DIR"
chown -R www-data:www-data "$APP_DIR/storage"
chmod 640 .env && chown root:www-data .env
sudo -u www-data php bin/console migrate

echo "==> PHP + Nginx"
cp deploy/php-production.ini /etc/php/8.3/fpm/conf.d/99-aicareer.ini
sed "s/career.example.com/$DOMAIN/g" deploy/nginx.conf > /etc/nginx/sites-available/aicareer-guide
ln -sf /etc/nginx/sites-available/aicareer-guide /etc/nginx/sites-enabled/aicareer-guide
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl restart php8.3-fpm nginx

echo "==> Cron (reminders every 15 min, daily backup)"
cat > /etc/cron.d/aicareer-guide <<CRON
*/15 * * * * www-data cd $APP_DIR && php bin/console cron >> storage/logs/cron.log 2>&1
30 2 * * * root bash $APP_DIR/deploy/backup.sh >> /var/log/aicareer-backup.log 2>&1
CRON

echo "==> HTTPS (Let's Encrypt)"
if ! certbot --nginx -d "$DOMAIN" -m "$EMAIL" --agree-tos --redirect -n; then
  echo
  echo "!! HTTPS failed. Usually the DNS record for $DOMAIN does not point at this server yet,"
  echo "   or ports 80/443 are closed in the Oracle Security List. Fix that, then run:"
  echo "   sudo certbot --nginx -d $DOMAIN -m $EMAIL --agree-tos --redirect -n"
fi

echo
echo "Done. Next:"
echo "  1. sudo nano $APP_DIR/.env   (GEMINI_API_KEY, MAIL_DRIVER=smtp + MAIL_PASSWORD, GOOGLE_*, VAPID_*)"
echo "  2. sudo systemctl reload php8.3-fpm"
echo "  3. sudo -u www-data php $APP_DIR/bin/console doctor"
echo "  4. Sign up at https://$DOMAIN with $EMAIL — that account becomes admin (/admin)."
