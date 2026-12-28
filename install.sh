#!/usr/bin/env bash
# ClientSpace installer.
#   * clean VPS: installs CloudPanel AND ClientSpace
#   * server that already has CloudPanel: adds ClientSpace only. It does not upgrade
#     the system, touch CloudPanel users or overwrite existing sites.
#
#   curl -fsSL https://clientspace.info/install | sudo bash
#
# Before running, point two DNS A records at this server:
#   cp.yourdomain.com       -> CloudPanel
#   hosting.yourdomain.com  -> ClientSpace
# The names are only suggestions: any two subdomains work.
# Non-interactive: set PANEL_DOMAIN, HOSTING_DOMAIN, ADMIN_EMAIL (and optionally
# ADMIN_PASSWORD, BASE_DOMAIN, DEFAULT_COUNTRY, DEFAULT_LANGUAGE).
# Optional, for customer subdomains (client.yourdomain.com): a third record
#   *.yourdomain.com        -> this server   (and BASE_DOMAIN=yourdomain.com)
# With CLOUDFLARE_TOKEN (optional, permission Zone > DNS > Edit) these records are created for you.
set -Eeuo pipefail

{ # the whole file is parsed before the first command runs
exec </dev/null

REPO="${CLIENTSPACE_REPO:-https://github.com/WeslleyHarakawa/ClientSpaceHosting.git}"
BRANCH="${CLIENTSPACE_BRANCH:-main}"
PHP_VERSION="8.4"
SITE_USER="clientspace"
CLP_SHA256="8146dbe0a488e7088b04071b0c34d59aa0ab1fe9dcec382d395fd155c9e6c476"

say()  { printf '\n\033[1;34m==>\033[0m \033[1m%s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m!!\033[0m %s\n' "$*"; }
die()  { printf '\033[1;31mError:\033[0m %s\n' "$*" >&2; exit 1; }
rand() { openssl rand -base64 48 | tr -dc 'a-zA-Z0-9' | cut -c1-"${1:-24}"; }
trap 'die "installation stopped at line $LINENO. Fix the message above and run the installer again."' ERR

[ "$(id -u)" -eq 0 ] || die "run as root (sudo bash install.sh)."
. /etc/os-release
case "$ID:$VERSION_ID" in
  ubuntu:22.04|ubuntu:24.04|ubuntu:26.04|debian:12|debian:13) ;;
  *) die "CloudPanel needs Ubuntu 22.04/24.04/26.04 or Debian 12/13. This is $PRETTY_NAME." ;;
esac
[ "$(awk '/MemTotal/{print int($2/1024)}' /proc/meminfo)" -ge 1800 ] || die "at least 2 GB of RAM is required."

ask() { # variable, question
  local value="${!1:-}"
  if [ -z "$value" ]; then
    [ -r /dev/tty ] || die "set $1 in the environment (no terminal to ask)."
    read -r -p "$2: " value </dev/tty
  fi
  printf -v "$1" '%s' "$value"
}

say "ClientSpace installer"
EXISTING=0; CURRENT_PANEL=""
if command -v clpctl >/dev/null; then
  EXISTING=1
  [ -x "/usr/bin/php$PHP_VERSION" ] || die "this CloudPanel has no PHP $PHP_VERSION. Update CloudPanel first."
  CURRENT_PANEL=$(sqlite3 /home/clp/htdocs/app/data/db.sq3 "select value from config where key='custom_domain'" 2>/dev/null || true)
  say "CloudPanel found: only ClientSpace will be added"
  [ -z "$CURRENT_PANEL" ] || PANEL_DOMAIN="${PANEL_DOMAIN:-$CURRENT_PANEL}"
fi
ask PANEL_DOMAIN   "Domain for CloudPanel (e.g. cp.example.com)"
ask HOSTING_DOMAIN "Domain for ClientSpace (e.g. hosting.example.com)"
ask ADMIN_EMAIL    "Administrator e-mail"
if [ -z "${BASE_DOMAIN+x}" ] && [ -r /dev/tty ]; then
  read -r -p "Domain for customer subdomains, e.g. example.com (Enter to skip): " BASE_DOMAIN </dev/tty || BASE_DOMAIN=""
fi
BASE_DOMAIN="${BASE_DOMAIN:-}"
if [ -z "${CLOUDFLARE_TOKEN+x}" ] && [ -r /dev/tty ]; then
  read -r -s -p "Cloudflare API token, creates the DNS records for you (Enter to skip): " CLOUDFLARE_TOKEN </dev/tty || CLOUDFLARE_TOKEN=""; echo
fi
CLOUDFLARE_TOKEN="${CLOUDFLARE_TOKEN:-}"
[[ "$CLOUDFLARE_TOKEN" =~ ^[A-Za-z0-9_-]*$ ]] || die "the Cloudflare token has characters it should not have. Copy it again."
# default country and language of the panel (the country also sets currency and date format)
while [ -z "${DEFAULT_COUNTRY+x}" ] && [ -r /dev/tty ]; do
  read -r -p "Default country, two letters, e.g. PT, BR, US (Enter to skip): " DEFAULT_COUNTRY </dev/tty || DEFAULT_COUNTRY=""
  [[ -z "$DEFAULT_COUNTRY" || "$DEFAULT_COUNTRY" =~ ^[A-Za-z]{2}$ ]] || { warn "use the two-letter code."; unset DEFAULT_COUNTRY; }
done
DEFAULT_COUNTRY="${DEFAULT_COUNTRY:-}"
while [ -n "$DEFAULT_COUNTRY" ] && [ -z "${DEFAULT_LANGUAGE+x}" ] && [ -r /dev/tty ]; do
  read -r -p "Default language: en es pt br fr de it nl ru zh (Enter = from the country): " DEFAULT_LANGUAGE </dev/tty || DEFAULT_LANGUAGE=""
  case "$DEFAULT_LANGUAGE" in br) DEFAULT_LANGUAGE=pt_BR ;; zh) DEFAULT_LANGUAGE=zh_CN ;; esac
  [[ -z "$DEFAULT_LANGUAGE" || "$DEFAULT_LANGUAGE" =~ ^(en|es|pt|pt_BR|fr|de|it|nl|ru|zh_CN)$ ]] || { warn "pick one from the list."; unset DEFAULT_LANGUAGE; }
done
DEFAULT_LANGUAGE="${DEFAULT_LANGUAGE:-}"
[ -z "$BASE_DOMAIN" ] || [[ "$BASE_DOMAIN" =~ ^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$ ]] || die "'$BASE_DOMAIN' is not a valid domain (lowercase, no https:// and no *)."
for d in "$PANEL_DOMAIN" "$HOSTING_DOMAIN"; do
  [[ "$d" =~ ^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$ ]] || die "'$d' is not a valid domain (lowercase, no https://)."
done
[ "$PANEL_DOMAIN" != "$HOSTING_DOMAIN" ] || die "the two domains must be different."
[[ "$ADMIN_EMAIL" =~ ^[^@[:space:]\']+@[^@[:space:]\']+\.[^@[:space:]\']+$ ]] || die "invalid e-mail."
SHOW_PASSWORD=0
if [ -z "${ADMIN_PASSWORD:-}" ] && [ -r /dev/tty ]; then
  while true; do
    read -r -s -p "Administrator password, min. 10 characters (Enter to generate one): " ADMIN_PASSWORD </dev/tty || ADMIN_PASSWORD=""; echo
    [ -n "$ADMIN_PASSWORD" ] || break
    if [ "${#ADMIN_PASSWORD}" -lt 10 ]; then warn "use at least 10 characters."; continue; fi
    read -r -s -p "Type the password again: " again </dev/tty || again=""; echo
    [ "$ADMIN_PASSWORD" = "$again" ] && break
    warn "the two passwords are different."
  done
fi
if [ -z "${ADMIN_PASSWORD:-}" ]; then ADMIN_PASSWORD="$(rand 20)Aa1"; SHOW_PASSWORD=1; fi
[ "${#ADMIN_PASSWORD}" -ge 10 ] || die "the administrator password needs at least 10 characters."
APP_DIR="/home/$SITE_USER/htdocs/$HOSTING_DOMAIN"
# never wipe a site that has something in it
if [ -d "$APP_DIR" ] && [ ! -f "$APP_DIR/artisan" ]; then
  [ -z "$(find "$APP_DIR" -mindepth 1 ! -name index.php ! -name index.html -print -quit)" ] \
    || die "$APP_DIR already has files. Choose another domain for ClientSpace."
fi

say "Installing prerequisites"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq curl wget sudo git unzip openssl sqlite3 jq ca-certificates >/dev/null

SERVER_IP=$(curl -fsS4 --max-time 10 https://api.ipify.org || hostname -I | awk '{print $1}')

# Cloudflare: the token goes in through a file descriptor, so it never shows in the process list
cf() { # method, path, [json]
  curl -sS --max-time 30 -X "$1" -H 'Content-Type: application/json' -K <(printf 'header = "Authorization: Bearer %s"\n' "$CLOUDFLARE_TOKEN") \
    ${3:+--data "$3"} "${CLOUDFLARE_API:-https://api.cloudflare.com/client/v4}$2"
}
cf_ok() { jq -e '.success == true' >/dev/null 2>&1 <<<"$1"; }
cf_zone() { # domain -> id of the closest zone the token can see
  local name="$1" answer id
  while [[ "$name" == *.* ]]; do
    answer=$(cf GET "/zones?name=$name") || return 2
    cf_ok "$answer" || return 2
    id=$(jq -r '.result[0].id // empty' <<<"$answer")
    if [ -n "$id" ]; then echo "$id"; return 0; fi
    name="${name#*.}"
  done
  return 1
}
CF_ERROR=""
cf_record() { # name, proxied. A record that already points elsewhere is never changed.
  local name="$1" zone answer other status=0
  zone=$(cf_zone "${name#\*.}") || status=$?
  case "$status" in
    0) ;;
    1) CF_ERROR="the Cloudflare token cannot see the domain of $name."; return 1 ;;
    *) CF_ERROR="Cloudflare refused the token or did not answer."; return 1 ;;
  esac
  answer=$(cf GET "/zones/$zone/dns_records?name=$name&per_page=100") || answer=""
  cf_ok "$answer" || { CF_ERROR="Cloudflare did not show the DNS records. The token needs Zone > DNS > Edit."; return 1; }
  other=$(jq -r '[.result[] | select(.type == "A" or .type == "AAAA" or .type == "CNAME")] | map(.content) | join(", ")' <<<"$answer")
  [ "$other" != "$SERVER_IP" ] || { echo "  $name already points here"; return 0; }
  [ -z "$other" ] || { CF_ERROR="$name already points to $other. Change or delete that record in Cloudflare if it is wrong."; return 1; }
  answer=$(cf POST "/zones/$zone/dns_records" "{\"type\":\"A\",\"name\":\"$name\",\"content\":\"$SERVER_IP\",\"ttl\":1,\"proxied\":$2}") || answer=""
  cf_ok "$answer" || { CF_ERROR="Cloudflare did not create $name. The token needs Zone > DNS > Edit."; return 1; }
  echo "  $name -> $SERVER_IP"
}
if [ -n "$CLOUDFLARE_TOKEN" ]; then
  say "Creating the DNS records in Cloudflare"
  # without the proxy, so that the certificates can be issued here
  for d in "$PANEL_DOMAIN" "$HOSTING_DOMAIN"; do cf_record "$d" false || die "$CF_ERROR"; done
  if [ -n "$BASE_DOMAIN" ]; then cf_record "*.$BASE_DOMAIN" true || warn "$CF_ERROR"; fi
  for d in "$PANEL_DOMAIN" "$HOSTING_DOMAIN"; do
    for _ in $(seq 12); do getent ahosts "$d" >/dev/null && break; sleep 5; done
  done
fi

for d in "$PANEL_DOMAIN" "$HOSTING_DOMAIN"; do
  getent ahosts "$d" >/dev/null || warn "$d does not resolve yet. Add an A record to $SERVER_IP, or SSL will fail."
done
if [ -n "$BASE_DOMAIN" ] && ! getent ahosts "clientspace-check.$BASE_DOMAIN" >/dev/null; then
  warn "*.$BASE_DOMAIN does not resolve yet. Add an A record named * to $SERVER_IP, or customer subdomains will not open."
fi

if [ "$EXISTING" -eq 0 ]; then
  say "Installing CloudPanel (this takes a few minutes)"
  apt-get -y -qq upgrade >/dev/null
  cd /root
  curl -fsSL https://installer.cloudpanel.io/ce/v2/install.sh -o cloudpanel-install.sh
  echo "$CLP_SHA256  cloudpanel-install.sh" | sha256sum -c - \
    || die "the CloudPanel installer changed. Get the new checksum from cloudpanel.io/docs and update CLP_SHA256."
  # Ubuntu 22.04 has no MySQL 8.4 build of CloudPanel
  DEFAULT_ENGINE=MYSQL_8.4
  [ "$ID:$VERSION_ID" = "ubuntu:22.04" ] && DEFAULT_ENGINE=MYSQL_8.0
  DB_ENGINE="${DB_ENGINE:-$DEFAULT_ENGINE}" bash cloudpanel-install.sh </dev/null

  # The first person to open :8443 creates the admin, so create it right away.
  if ! clpctl user:list 2>/dev/null | grep -q "$ADMIN_EMAIL"; then
    say "Creating the CloudPanel administrator"
    clpctl user:add --userName=admin --email="$ADMIN_EMAIL" --firstName=Admin --lastName=User \
      --password="$ADMIN_PASSWORD" --role=admin --timezone=UTC --status=1
  fi
fi

if [ ! -f "$APP_DIR/artisan" ]; then
  say "Creating the site $HOSTING_DOMAIN"
  [ -d "$APP_DIR" ] || clpctl site:add:php --domainName="$HOSTING_DOMAIN" --phpVersion="$PHP_VERSION" \
    --vhostTemplate='Laravel 13' --siteUser="$SITE_USER" --siteUserPassword="$(rand 24)Aa1"
  find "$APP_DIR" -mindepth 1 -delete
  say "Downloading ClientSpace"
  sudo -u "$SITE_USER" -H git clone -q --depth 1 --branch "$BRANCH" "$REPO" "$APP_DIR"
fi

say "Installing PHP dependencies"
PHP="/usr/bin/php$PHP_VERSION"
as_site() { sudo -u "$SITE_USER" -H "$@"; }
cd "$APP_DIR"
as_site "$PHP" /usr/local/bin/composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader -q

if [ ! -f .env ]; then
  say "Creating the database"
  DB_PASSWORD="$(rand 28)Aa1"
  clpctl db:add --domainName="$HOSTING_DOMAIN" --databaseName=clientspace --databaseUserName=clientspace \
    --databaseUserPassword="$DB_PASSWORD"
  as_site cp .env.example .env
  set_env() { sed -i "s|^$1=.*|$1=$2|" .env; }
  set_env APP_URL "https://$HOSTING_DOMAIN"
  set_env DB_PASSWORD "$DB_PASSWORD"
  set_env CLOUDPANEL_URL "https://$PANEL_DOMAIN"
  set_env CLIENTSPACE_SERVER_IP "$SERVER_IP"
  set_env CLIENTSPACE_BASE_DOMAINS "$BASE_DOMAIN"
  set_env MAIL_FROM_ADDRESS "noreply@${HOSTING_DOMAIN#*.}"
  chmod 600 .env
  as_site "$PHP" artisan key:generate --force -q
fi

# running the installer again with BASE_DOMAIN set turns subdomains on
[ -z "$BASE_DOMAIN" ] || sed -i "s|^CLIENTSPACE_BASE_DOMAINS=.*|CLIENTSPACE_BASE_DOMAINS=$BASE_DOMAIN|" .env

say "Creating tables and the administrator"
as_site "$PHP" artisan migrate --force --seed -q
as_site env CLIENTSPACE_ADMIN_PASSWORD="$ADMIN_PASSWORD" "$PHP" artisan clientspace:admin "$ADMIN_EMAIL" --server=127.0.0.1
if [ -n "$DEFAULT_COUNTRY" ]; then
  as_site "$PHP" artisan clientspace:region "$DEFAULT_COUNTRY" ${DEFAULT_LANGUAGE:+"$DEFAULT_LANGUAGE"} ||
    warn "unknown country: set it in Settings > General."
fi
if [ -n "$CLOUDFLARE_TOKEN" ]; then # kept in Settings > Cloudflare, for the customer subdomains
  printf '%s' "$CLOUDFLARE_TOKEN" | as_site "$PHP" artisan clientspace:cloudflare || warn "the token was not saved: paste it in Settings > Cloudflare."
fi
as_site "$PHP" artisan optimize -q

say "Installing the provisioning helper"
sed "s|__APP_ROOT__|$APP_DIR|" scripts/clientspace-provision.sh > /usr/local/bin/clientspace-provision
chown root:root /usr/local/bin/clientspace-provision
chmod 755 /usr/local/bin/clientspace-provision
echo "$SITE_USER ALL=(root) NOPASSWD: /usr/local/bin/clientspace-provision" > /etc/sudoers.d/clientspace
chmod 440 /etc/sudoers.d/clientspace
visudo -cf /etc/sudoers.d/clientspace >/dev/null

if [ ! -x /usr/local/bin/wp ]; then
  say "Installing WP-CLI"
  curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o /usr/local/bin/wp
  chmod 755 /usr/local/bin/wp
fi

# background jobs, without a daemon to babysit
echo "* * * * * $SITE_USER $PHP $APP_DIR/artisan queue:work --stop-when-empty --timeout=1800 >/dev/null 2>&1" > /etc/cron.d/clientspace
echo "17 4 * * * $SITE_USER $PHP $APP_DIR/artisan clientspace:update --auto >/dev/null 2>&1" >> /etc/cron.d/clientspace
echo "37 6 * * * $SITE_USER $PHP $APP_DIR/artisan clientspace:invoices --auto >/dev/null 2>&1" >> /etc/cron.d/clientspace
echo "41 */3 * * * $SITE_USER $PHP $APP_DIR/artisan clientspace:disk >/dev/null 2>&1" >> /etc/cron.d/clientspace
chmod 644 /etc/cron.d/clientspace

say "Publishing CloudPanel on $PANEL_DOMAIN"
if [ "$PANEL_DOMAIN" != "$CURRENT_PANEL" ] && [ ! -f "/etc/nginx/sites-enabled/$PANEL_DOMAIN.conf" ]; then
  clpctl site:add:reverse-proxy --domainName="$PANEL_DOMAIN" --reverseProxyUrl='https://127.0.0.1:8443' \
    --siteUser=clppanel --siteUserPassword="$(rand 24)Aa1"
fi

say "Requesting SSL certificates"
CERT_DOMAINS="$HOSTING_DOMAIN"
[ "$PANEL_DOMAIN" = "$CURRENT_PANEL" ] || CERT_DOMAINS="$CERT_DOMAINS $PANEL_DOMAIN"
for d in $CERT_DOMAINS; do
  clpctl lets-encrypt:install:certificate --domainName="$d" || warn "no certificate for $d yet: check its DNS, then run: clpctl lets-encrypt:install:certificate --domainName=$d"
done

# tells the project that this installation exists (what is sent is listed in the README).
# Turn it off with CLIENTSPACE_NO_PING=1.
if [ "${CLIENTSPACE_NO_PING:-0}" = 1 ]; then
  as_site sh -c "echo CLIENTSPACE_NO_PING=1 >> '$APP_DIR/.env'"
  as_site "$PHP" "$APP_DIR/artisan" optimize -q || true
else
  as_site "$PHP" "$APP_DIR/artisan" clientspace:ping install || true
fi

cat <<EOF

$(printf '\033[1;32mClientSpace is installed.\033[0m')

  ClientSpace : https://$HOSTING_DOMAIN
  CloudPanel  : https://$PANEL_DOMAIN

  E-mail      : $ADMIN_EMAIL
  Password    : $([ "$SHOW_PASSWORD" -eq 1 ] && echo "$ADMIN_PASSWORD" || echo "the one you chose")      (ClientSpace$([ "$EXISTING" -eq 1 ] || echo "; CloudPanel user name: admin"))
$([ "$EXISTING" -eq 1 ] && echo "  CloudPanel keeps your current users and passwords.")

$([ "$SHOW_PASSWORD" -eq 1 ] && echo "Save the password now: it is not stored in clear text. Change it after the first sign-in.")
EOF
exit 0
}
