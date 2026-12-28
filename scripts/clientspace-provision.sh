#!/bin/bash
# The only thing the web user may run as root (see /etc/sudoers.d/clientspace).
# Every argument that ends up in a path or a command is validated here again:
# never trust the web application from a root script.
set -o pipefail

APP_ROOT="__APP_ROOT__"
DEFAULT_PAGE="$APP_ROOT/public/default-index.html"
SUSPENDED_PAGE="$APP_ROOT/public/suspended-index.html"
CLOUDPANEL_DB="/home/clp/htdocs/app/data/db.sq3"
WP_CLI="/usr/local/bin/wp"

die() { echo "clientspace-provision: $*" >&2; exit 1; }
domain_ok() { [[ "$1" =~ ^([a-zA-Z0-9]([a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$ ]] || die "invalid domain"; }
user_ok() {
  [[ "$1" =~ ^[a-z][a-z0-9_-]{0,31}$ ]] || die "invalid site user"
  case "$1" in root|clp|mysql|www-data|nobody|daemon|bin|sys|admin|ubuntu|debian) die "reserved user" ;; esac
}
# the document root of a site, only if it really is inside that user's htdocs (no symlink tricks)
doc_root() {
  local domain="$1" user="$2" conf root
  conf="/etc/nginx/sites-enabled/$domain.conf"
  root=$(awk '$1=="root"{sub(/;$/,"",$2); print $2; exit}' "$conf" 2>/dev/null)
  root=${root:-/home/$user/htdocs/$domain}
  root=${root%/}
  [[ "$root" == "/home/$user/htdocs/"* ]] || die "document root outside the site folder"
  [ "$(realpath -m -- "$root")" = "$root" ] || die "document root is a symlink"
  echo "$root"
}
# Site folders belong to the client, who can swap a file for a link at any moment: whatever is written, moved or
# removed in there is done as the site user, never as root.
put_page() { # page file user
  cat "$1" | sudo -u "$3" tee "$2" >/dev/null && sudo -u "$3" chmod 644 "$2"
}
purge_cache() { varnishadm "ban req.http.host ~ ^(www\.)?${1//./\\.}\$" >/dev/null 2>&1 || true; }

# index.php that sends every request of the site to another address (permanent redirect)
write_redirect() { # domain user url
  local root
  [[ "$3" =~ ^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?(/[A-Za-z0-9._~/%?#\&=+:@,\;!-]*)?$ ]] || die "invalid redirect address"
  root=$(doc_root "$1" "$2") || exit 1
  sudo -u "$2" rm -f -- "$root/index.html" "$root/index.php"
  printf '%s\n' '<?php' "\$to = '$3';" \
    '$path = parse_url($to, PHP_URL_PATH);' \
    '// a bare address keeps the page the visitor asked for' \
    "if (! \$path || \$path === '/') { \$to = rtrim(\$to, '/').\$_SERVER['REQUEST_URI']; }" \
    "header('Cache-Control: max-age=3600');" \
    "header('Location: '.\$to, true, 301);" | sudo -u "$2" tee "$root/index.php" >/dev/null || die "could not write the redirect"
  purge_cache "$1"
}

cp_value() { sqlite3 -safe "$CLOUDPANEL_DB" "$1" 2>/dev/null; }
# writes a client file with the root credentials of the databases; they come from CloudPanel and never appear in the process list
db_credentials() { # file
  clpctl db:show:master-credentials 2>/dev/null | awk -F'|' 'NF>3{k=$2; v=$3; gsub(/^ +| +$/,"",k); gsub(/^ +| +$/,"",v)
    if (k=="Host") h=v; if (k=="Port") p=v; if (k=="User Name") u=v; if (k=="Password") w=v}
    END{printf "[client]\nhost=%s\nport=%s\nuser=%s\npassword=\"%s\"\n",h,p,u,w}' > "$1"
}
password_ok() { [[ "$1" =~ ^[[:print:]]{8,72}$ ]] || die "invalid password"; }

# Sites without files of their own (reverse proxy, Node.js, Python) are suspended in nginx: every
# request gets the suspended page. One marked line per server block, taken out again to resume.
SUSPENDED_COPY=/var/lib/clientspace/suspended.html
nginx_suspend() { # conf
  local new
  grep -q '# clientspace-suspended$' "$1" && return 0
  install -D -m 644 "$SUSPENDED_PAGE" "$SUSPENDED_COPY" && chmod 755 "$(dirname "$SUSPENDED_COPY")" || die "no suspended page"
  new=$(mktemp)
  awk -v page="$SUSPENDED_COPY" '{ print }
    /^[ \t]*server_name[ \t]/ { print "  error_page 503 /clientspace-suspended.html; location = /clientspace-suspended.html { internal; alias " page "; } if ($uri !~ \"^/([.]well-known/|clientspace-suspended[.]html$)\") { return 503; } # clientspace-suspended" }' "$1" > "$new"
  grep -q '# clientspace-suspended$' "$new" || { rm -f "$new"; die "could not suspend this site"; }
  nginx_replace "$1" "$new"
}
nginx_resume() { # conf
  local new
  grep -q '# clientspace-suspended$' "$1" || return 0
  new=$(mktemp)
  sed '/# clientspace-suspended$/d' "$1" > "$new"
  nginx_replace "$1" "$new"
}
# puts the new file in place only if nginx accepts it
nginx_replace() { # conf new
  local old
  old=$(mktemp)
  cat "$1" > "$old"
  cat "$2" > "$1"
  if ! nginx -t >/dev/null 2>&1; then
    cat "$old" > "$1"; rm -f "$old" "$2"
    die "nginx refused the change"
  fi
  rm -f "$old" "$2"
  systemctl reload nginx
}

ACTION=$1; shift || die "no action"

case "$ACTION" in
  options) # what this CloudPanel offers when creating a site
    clpctl vhost-templates:list 2>/dev/null | awk -F'|' 'NF>3{gsub(/^ +| +$/,"",$2); if ($2!="Name") print "template=" $2}'
    for d in /etc/php/*/fpm; do v=${d%/fpm}; echo "php=${v##*/}"; done
    for f in /usr/bin/python3.* /usr/local/bin/python3.*; do [[ "$f" =~ /python(3\.[0-9]+)$ ]] && [ -x "$f" ] && echo "python=${BASH_REMATCH[1]}"; done
    grep -ohE 'nodejsVersionChoices = \[[^]]*\]' /home/clp/htdocs/app/files/src/Form/SiteNewNodejsType.php 2>/dev/null | grep -oE '=> [0-9]+' | awk '{print "node=" $2}'
    true
    ;;
  self-update) # backup, new code and migrations; the logic lives in update.sh of the official repository
    tmp=$(mktemp -d)
    git clone -q --depth 1 https://github.com/WeslleyHarakawa/ClientSpaceHosting.git "$tmp/repo" || die "could not download the update"
    bash "$tmp/repo/update.sh" "$APP_ROOT"; code=$?
    rm -rf "$tmp"
    exit $code
    ;;
  create-php) # domain phpVersion template user password
    domain_ok "$1"; user_ok "$4"
    clpctl site:add:php --domainName="$1" --phpVersion="$2" --vhostTemplate="$3" --siteUser="$4" --siteUserPassword="$5" 2>&1 || exit 1
    root=$(doc_root "$1" "$4") || exit 1
    if [ -d "$root" ] && [ -f "$DEFAULT_PAGE" ]; then
      sudo -u "$4" rm -f -- "$root/index.php" "$root/index.html"
      put_page "$DEFAULT_PAGE" "$root/index.html" "$4"
    fi
    ;;
  create-redirect) # domain phpVersion user password url
    domain_ok "$1"; user_ok "$3"
    clpctl site:add:php --domainName="$1" --phpVersion="$2" --vhostTemplate=Generic --siteUser="$3" --siteUserPassword="$4" 2>&1 || exit 1
    write_redirect "$1" "$3" "$5"
    ;;
  set-redirect) # domain user url
    domain_ok "$1"; user_ok "$2"
    write_redirect "$1" "$2" "$3"
    ;;
  create-static) # domain user password
    domain_ok "$1"; user_ok "$2"
    clpctl site:add:static --domainName="$1" --siteUser="$2" --siteUserPassword="$3" 2>&1
    ;;
  create-nodejs) # domain version user password [appPort]
    domain_ok "$1"; user_ok "$3"
    clpctl site:add:nodejs --domainName="$1" --nodejsVersion="$2" --appPort="${5:-3000}" --siteUser="$3" --siteUserPassword="$4" 2>&1
    ;;
  create-python) # domain version user password [appPort]
    domain_ok "$1"; user_ok "$3"
    clpctl site:add:python --domainName="$1" --pythonVersion="$2" --appPort="${5:-8000}" --siteUser="$3" --siteUserPassword="$4" 2>&1
    ;;
  create-reverse-proxy) # domain url user password
    domain_ok "$1"; user_ok "$3"
    [[ "$2" =~ ^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?(/[A-Za-z0-9._~/%-]*)?$ ]] || die "invalid address"
    clpctl site:add:reverse-proxy --domainName="$1" --reverseProxyUrl="$2" --siteUser="$3" --siteUserPassword="$4" 2>&1
    ;;
  change-password) # user password [domain]
    # the site user is a system user; CloudPanel has no command for its password
    user_ok "$1"; password_ok "$2"
    [ "$(cp_value "SELECT count(*) FROM site WHERE user='$1';")" = 1 ] || die "not a site user"
    if [ -n "$3" ]; then
      domain_ok "$3"
      [ "$(cp_value "SELECT count(*) FROM site WHERE user='$1' AND domain_name='$3';")" = 1 ] || die "this user belongs to another site"
    fi
    printf '%s:%s\n' "$1" "$2" | chpasswd || die "the password was not changed"
    ;;
  change-db-password) # dbUser password [domain user]
    [[ "$1" =~ ^[A-Za-z0-9][A-Za-z0-9_-]{0,31}$ ]] && [ "$1" != root ] || die "invalid database user"
    password_ok "$2"
    if [ -n "$3" ]; then
      domain_ok "$3"
      [ "$(cp_value "SELECT count(*) FROM database_user u JOIN database d ON d.id=u.database_id JOIN site s ON s.id=d.site_id WHERE u.user_name='$1' AND s.domain_name='$3';")" = 1 ] \
        || die "this database user belongs to another site"
    fi
    [ "$(cp_value "SELECT count(*) FROM database_user WHERE user_name='$1';")" = 1 ] || die "unknown database user"
    cred=$(mktemp); trap 'rm -f "$cred"' EXIT
    db_credentials "$cred"
    pass=${2//\\/\\\\}; pass=${pass//\'/\\\'}
    printf "ALTER USER '%s'@'%%' IDENTIFIED BY '%s';\n" "$1" "$pass" | mysql --defaults-extra-file="$cred" 2>&1 || die "the database refused the change"
    # WordPress keeps the password in its own file
    if [ -n "$4" ]; then
      domain_ok "$3"; user_ok "$4"
      root=$(doc_root "$3" "$4") || exit 1
      [ -d "$root.active" ] && root="$root.active"
      if [ -f "$root/wp-config.php" ]; then
        sudo -u "$4" -H -- "$WP_CLI" --path="$root" config set DB_PASSWORD "$2" --type=constant 2>&1 || die "the password was changed, but not in wp-config.php"
      fi
    fi
    ;;
  add-db) # domain database dbUser password
    domain_ok "$1"
    clpctl db:add --domainName="$1" --databaseName="$2" --databaseUserName="$3" --databaseUserPassword="$4" 2>&1
    ;;
  ssl)
    domain_ok "$1"
    # a www site also answers for the bare domain; try to cover both, then only the site
    if [[ "$1" == www.* ]] && clpctl lets-encrypt:install:certificate --domainName="$1" --subjectAlternativeName="${1#www.}" 2>&1; then exit 0; fi
    clpctl lets-encrypt:install:certificate --domainName="$1" 2>&1 || true
    ;;
  wp-install) # domain user dbName dbUser dbPass wpUser wpPass email
    domain_ok "$1"; user_ok "$2"
    root=$(doc_root "$1" "$2") || exit 1
    wp() { sudo -u "$SITE_USER" -H -- "$WP_CLI" --path="$root" "$@" 2>&1; }
    SITE_USER="$2"
    cd "$root" || die "no document root"
    sudo -u "$2" rm -f -- index.html index.php
    [ -f wp-login.php ] || wp core download
    wp config create --dbname="$3" --dbuser="$4" --dbpass="$5" --dbhost=127.0.0.1 --force
    wp core install --url="https://$1" --title="My WordPress Site" --admin_user="$6" --admin_password="$7" --admin_email="$8" \
      && echo "WORDPRESS_INSTALLED_SUCCESSFULLY"
    ;;
  wp-change-password) # domain user wpUser password
    domain_ok "$1"; user_ok "$2"
    root=$(doc_root "$1" "$2") || exit 1
    sudo -u "$2" -H -- "$WP_CLI" --path="$root" user update "$3" --user_pass="$4" 2>&1
    ;;
  suspend) # domain user
    domain_ok "$1"; user_ok "$2"
    conf="/etc/nginx/sites-enabled/$1.conf"
    [ -f "$conf" ] || die "this site is not on this server"
    case "$(cp_value "SELECT type FROM site WHERE domain_name='$1';")" in
      reverse-proxy|nodejs|python) nginx_suspend "$conf"; exit 0 ;;
    esac
    root=$(doc_root "$1" "$2") || exit 1
    # already suspended: both pages are the same. Anything else named like that would keep the site online
    if [ -e "$root.active" ] || [ -L "$root.active" ]; then
      sudo -u "$2" cmp -s -- "$root/index.html" "$root/index.php" || die "$root.active is in the way: remove it and suspend again"
    fi
    if [ -d "$root" ] && [ ! -e "$root.active" ]; then
      sudo -u "$2" mv -T -- "$root" "$root.active" || die "could not move the site folder"
      sudo -u "$2" mkdir -- "$root" && put_page "$SUSPENDED_PAGE" "$root/index.html" "$2" && put_page "$SUSPENDED_PAGE" "$root/index.php" "$2" \
        || die "could not write the suspended page"
      systemctl reload nginx
      purge_cache "$1"
    fi
    ;;
  unsuspend)
    domain_ok "$1"; user_ok "$2"
    conf="/etc/nginx/sites-enabled/$1.conf"
    [ -f "$conf" ] || die "this site is not on this server"
    nginx_resume "$conf"
    root=$(doc_root "$1" "$2") || exit 1
    if [ -d "$root.active" ]; then
      sudo -u "$2" rm -rf -- "$root" && sudo -u "$2" mv -T -- "$root.active" "$root" || die "could not bring the site folder back"
      systemctl reload nginx
      purge_cache "$1"
    fi
    ;;
  delete) # domain [user]
    domain_ok "$1"
    # a site with this name that belongs to somebody else is never removed
    if [ -n "$2" ]; then
      owner=$(cp_value "SELECT user FROM site WHERE domain_name='$1';")
      [ -z "$owner" ] || [ "$owner" = "$2" ] || die "this site belongs to another user"
    fi
    clpctl site:delete --domainName="$1" --force 2>&1
    ;;
  disk-usage) # only reads: the disk, what each site runs, the home folder of every site user and the databases
    # what root keeps for itself is not room for the sites: the total is what is used plus what is really free
    df -B1 --output=used,avail /home | awk 'NR==2{printf "disk|%.0f|%.0f\n",$1+$2,$1}'
    # what each site runs: type, application and version, as CloudPanel knows them; the last field says if WordPress is there
    while IFS='|' read -r domain user folder type app version; do
      [[ "$user" =~ ^[A-Za-z0-9._-]+$ && "$domain" =~ ^[A-Za-z0-9.-]+$ && "$folder" != *..* ]] && [ ! -L "/home/$user" ] || continue
      wp=0; for f in "/home/$user/htdocs/$folder" "/home/$user/htdocs/$folder.active"; do [ -f "$f/wp-config.php" ] && [ ! -L "$f/wp-config.php" ] && wp=1; done
      [[ "$folder" =~ ^[A-Za-z0-9._/-]+$ ]] || folder=
      echo "kind|$domain|$type|$app|$version|$wp|$folder"
    done < <(cp_value "SELECT s.domain_name, s.user, s.root_directory, s.type, COALESCE(s.application,''), COALESCE(p.php_version, n.nodejs_version, y.python_version, '')
      FROM site s LEFT JOIN php_settings p ON p.site_id=s.id LEFT JOIN nodejs_settings n ON n.site_id=s.id LEFT JOIN python_settings y ON y.site_id=s.id;")
    # the name and the user of each database; never the passwords
    cp_value "SELECT 'dbname|' || s.domain_name || '|' || d.name || '|' || COALESCE((SELECT u.user_name FROM database_user u WHERE u.database_id=d.id ORDER BY u.id LIMIT 1),'') FROM database d JOIN site s ON s.id=d.site_id ORDER BY d.id;" || true
    # which client login sees each site in CloudPanel
    cp_value "SELECT 'login|' || s.domain_name || '|' || u.user_name FROM user_sites l JOIN user u ON u.id=l.user_id JOIN site s ON s.id=l.site_id WHERE u.role='ROLE_USER' ORDER BY u.id;" || true
    # slowly and last in the queue for the disk, so the sites do not notice
    renice -n 19 $$ >/dev/null 2>&1; ionice -c 3 -p $$ 2>/dev/null
    while IFS= read -r user; do
      [[ "$user" =~ ^[A-Za-z0-9._-]+$ ]] && [ -d "/home/$user" ] && [ ! -L "/home/$user" ] || continue
      size=$(du -sx --block-size=1 -- "/home/$user" 2>/dev/null | cut -f1)
      [[ "$size" =~ ^[0-9]+$ ]] && echo "files|$user|$size"
    done < <(cp_value "SELECT DISTINCT user FROM site;")
    tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT
    db_credentials "$tmp/cred"
    # MySQL 8 keeps these numbers for a day unless told otherwise; MariaDB skips the comment
    if mysql --defaults-extra-file="$tmp/cred" -N -B -e '/*!80000 SET SESSION information_schema_stats_expiry=0 */; SELECT table_schema, SUM(COALESCE(data_length,0)+COALESCE(index_length,0)) FROM information_schema.tables GROUP BY table_schema' > "$tmp/sizes" 2>/dev/null; then
      cp_value "SELECT d.name || '|' || s.domain_name FROM database d JOIN site s ON s.id=d.site_id;" > "$tmp/names"
      awk -F'\t' 'NR==FNR{size[$1]=$2; next} {split($0,n,"|"); sum[n[2]]+=size[n[1]]} END{for (d in sum) printf "db|%s|%.0f\n",d,sum[d]}' "$tmp/sizes" "$tmp/names"
      echo "databases|ok"
    else
      echo "databases|unread"
    fi
    echo "end|"
    ;;
  list-sites)
    find /home/*/htdocs -maxdepth 1 -mindepth 1 -type d 2>/dev/null
    ;;
  discover-tech) # /home/<user>/htdocs/<domain>
    path=$(realpath -e -- "$1" 2>/dev/null) || die "no such path"
    [[ "$path" =~ ^/home/([^/]+)/htdocs/[^/]+$ ]] || die "path not allowed"
    owner=${BASH_REMATCH[1]}
    if [ -f "$path/wp-config.php" ] && [ ! -L "$path/wp-config.php" ]; then
      echo "TYPE:WORDPRESS"
      sudo -u "$owner" grep -E "DB_NAME|DB_USER|DB_PASSWORD" "$path/wp-config.php" | sed "s/define(.*'\(.*\)'.*,.*'\(.*\)'.*);/\1=\2/" | tr -d "'\""
    elif [ -f "$path/.env" ] && [ ! -L "$path/.env" ]; then
      echo "TYPE:GENERIC"
      sudo -u "$owner" grep -E "^(DB_DATABASE|DB_USERNAME|DB_PASSWORD)=" "$path/.env" | tr -d "'\""
    else
      echo "TYPE:STATIC"
    fi
    ;;
  cp-sql) # SQL on stdin, base64. -safe blocks .shell, .system, .import and friends
    base64 -d | sqlite3 -safe -bail "$CLOUDPANEL_DB"
    ;;
  *)
    die "unknown action"
    ;;
esac
