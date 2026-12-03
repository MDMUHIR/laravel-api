#!/usr/bin/env bash
# ---------------------------------------------------------------------------
# Kidspare API - install / update on cPanel shared hosting
#
#   cd /home/kidspare/kidspare-api
#   bash deploy.sh            # first install AND every later update
#   bash deploy.sh --seed     # also (re)creates the admin from ADMIN_* in .env
#
# The script picks /opt/cpanel/ea-php84 (or ea-php83) automatically; to force a binary:
#   PHP=/opt/cpanel/ea-php83/root/usr/bin/php bash deploy.sh
# ---------------------------------------------------------------------------
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

# On cPanel the plain "php" in scripts can be php-cgi or a build without the extensions Laravel
# needs, so prefer cPanel's command-line PHP 8.4 / 8.3 when it exists.
if [[ -z "${PHP:-}" ]]; then
  for candidate in /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php php; do
    if command -v "$candidate" >/dev/null 2>&1; then PHP="$candidate"; break; fi
  done
fi
SEED=0
[[ "${1:-}" == "--seed" ]] && SEED=1

step() { printf '\n\033[1;33m==> %s\033[0m\n' "$1"; }
fail() { printf '\n\033[1;31mERROR: %s\033[0m\n' "$1"; exit 1; }

step "Checking PHP version"
"$PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' \
  || fail "PHP 8.3+ required (found $("$PHP" -r 'echo PHP_VERSION;')). Use PHP=/path/to/php83 bash deploy.sh"
"$PHP" -v | head -1

step "Checking for leftover merge-conflict markers"
if grep -rIlE '^(<<<<<<<|>>>>>>>) ' app bootstrap config database routes resources public 2>/dev/null | grep -q .; then
  grep -rIlE '^(<<<<<<<|>>>>>>>) ' app bootstrap config database routes resources public
  fail "Fix the conflict markers in the files above first."
fi

step "Checking .env"
if [[ ! -f .env ]]; then
  cp .env.production.example .env
  fail ".env was missing - created it from .env.production.example. Edit it (DB_*, MAIL_*, ADMIN_*) and run this script again."
fi
grep -q 'CHANGE_ME' .env && fail ".env still contains CHANGE_ME values. Fill them in and run again."

step "Installing PHP dependencies"
if command -v composer >/dev/null 2>&1; then
  if [[ "$PHP" == "php" ]]; then
    composer install --no-dev --optimize-autoloader --no-interaction
  else
    # run composer's phar with the chosen PHP binary
    "$PHP" "$(command -v composer)" install --no-dev --optimize-autoloader --no-interaction
  fi
elif [[ -f vendor/autoload.php ]]; then
  echo "composer not found, using the uploaded vendor/ folder"
else
  fail "composer is not available and vendor/ is missing. Upload the release zip (it contains vendor/)."
fi

step "Folders and permissions"
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs storage/app/public bootstrap/cache public/images
chmod -R 775 storage bootstrap/cache public/images
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php

step "Application key"
if ! grep -qE '^APP_KEY=base64:' .env; then
  "$PHP" artisan key:generate --force
else
  echo "APP_KEY already set"
fi

"$PHP" artisan down --retry=30 || true
trap '"$PHP" artisan up >/dev/null 2>&1 || true' EXIT

step "Database migrations"
"$PHP" artisan config:clear
"$PHP" artisan migrate --force

if [[ $SEED -eq 1 ]]; then
  step "Creating / updating the admin account"
  "$PHP" artisan db:seed --class=UserSeeder --force
fi

step "Optimising"
"$PHP" artisan optimize:clear
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan cache:clear

"$PHP" artisan up
trap - EXIT

step "Done"
echo "Check: curl -s https://api.kidspare.shop/api/categories | head -c 200"
