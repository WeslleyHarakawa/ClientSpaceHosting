#!/usr/bin/env bash
# Updates an installed ClientSpace Hosting: database backup, new code, dependencies, migrations.
#   curl -fsSL https://clientspace.info/update | sudo bash
# The Updates page of the admin panel runs the same script.
{
set -euo pipefail
REPO="https://github.com/WeslleyHarakawa/ClientSpaceHosting.git"
PHP=/usr/bin/php8.4
HELPER=/usr/local/bin/clientspace-provision

die() { echo "update: $*" >&2; exit 1; }
[ "$(id -u)" -eq 0 ] || die "run as root: curl -fsSL https://clientspace.info/update | sudo bash"
APP="${1:-$(sed -n 's/^APP_ROOT="\(.*\)"$/\1/p' "$HELPER" 2>/dev/null)}"
[ -n "$APP" ] && [ -f "$APP/artisan" ] || die "ClientSpace was not found on this server."
OWNER=$(stat -c %U "$APP")
[ "$OWNER" != "root" ] || die "$APP must belong to the site user, not to root."
exec 9>/run/clientspace-update.lock
flock -n 9 || die "an update is already running."

as_site() { sudo -u "$OWNER" -H "$@"; }
cd "$APP"
echo "[$(date '+%F %T')] Updating $APP from version $(cat VERSION 2>/dev/null || echo '?')"

echo "> database backup"
DB=$(sed -n 's/^DB_DATABASE=//p' .env | tr -d '"')
install -d -m 700 /var/backups/clientspace
clpctl db:export --databaseName="$DB" --file="/var/backups/clientspace/$DB-$(date +%Y%m%d-%H%M%S).sql.gz"
ls -1t /var/backups/clientspace/*.sql.gz | tail -n +11 | xargs -r rm -f

echo "> new code"
# pages edited in Settings > Pages templates are kept, and must not stop the update
KEEP=$(mktemp -d)
for f in public/default-index.html public/suspended-index.html; do
  if ! as_site git diff --quiet -- "$f" 2>/dev/null; then cp -a "$f" "$KEEP/"; as_site git checkout -q -- "$f"; fi
done
restore_pages() { for f in "$KEEP"/*.html; do [ -f "$f" ] && cp -a "$f" "$APP/public/"; done; rm -rf "$KEEP"; }
trap restore_pages EXIT
if ! as_site git pull --ff-only -q 2>/dev/null; then
  # the published history was rewritten: follow it, but never over local changes
  [ -z "$(as_site git status --porcelain --untracked-files=no)" ] || die "local changes in $APP stop the update"
  as_site git fetch -q origin "$(as_site git rev-parse --abbrev-ref HEAD)"
  as_site git reset -q --hard FETCH_HEAD
fi
echo "> dependencies"
as_site "$PHP" /usr/local/bin/composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader -q
echo "> database"
as_site "$PHP" artisan migrate --force
for c in optimize:clear cache:clear optimize view:cache; do as_site "$PHP" artisan "$c" -q; done

echo "> server helper"
# the helper runs as root: take it from a fresh root-owned copy of the official repository,
# never from the site folder, which the web user can write to
SRC=$(mktemp -d)
trap 'rm -rf "$SRC"; restore_pages' EXIT
git clone -q --depth 1 "$REPO" "$SRC/repo"
sed "s|__APP_ROOT__|$APP|g" "$SRC/repo/scripts/clientspace-provision.sh" > "$SRC/helper"
bash -n "$SRC/helper"
install -o root -g root -m 755 "$SRC/helper" "$HELPER"
grep -q "clientspace:update" /etc/cron.d/clientspace 2>/dev/null || \
  echo "17 4 * * * $OWNER $PHP $APP/artisan clientspace:update --auto >/dev/null 2>&1" >> /etc/cron.d/clientspace

grep -q "clientspace:invoices" /etc/cron.d/clientspace 2>/dev/null || \
  echo "37 6 * * * $OWNER $PHP $APP/artisan clientspace:invoices --auto >/dev/null 2>&1" >> /etc/cron.d/clientspace

grep -q "clientspace:disk" /etc/cron.d/clientspace 2>/dev/null || \
  echo "41 */3 * * * $OWNER $PHP $APP/artisan clientspace:disk >/dev/null 2>&1" >> /etc/cron.d/clientspace
# the first measurement now, in the background: a server with many files takes some minutes
setsid nohup sudo -u "$OWNER" -H "$PHP" "$APP/artisan" clientspace:disk >/dev/null 2>&1 9>&- </dev/null &

# installation notice (see README), unless .env has CLIENTSPACE_NO_PING=1
as_site "$PHP" artisan clientspace:ping update || true
echo "[$(date '+%F %T')] Updated to version $(cat VERSION)"
exit 0
}
