#!/usr/bin/env bash
# Deploy the latest code:  sudo bash /var/www/aicareer-guide/deploy/update.sh
set -euo pipefail
cd /var/www/aicareer-guide
git pull --ff-only
chown -R www-data:www-data storage
sudo -u www-data php bin/console migrate
systemctl reload php8.3-fpm
echo "Updated to $(git rev-parse --short HEAD)"
