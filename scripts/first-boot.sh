#!/usr/bin/env bash
# First boot of a new server (cloud-init "user data" or by hand):
#
#   curl -fsSL https://clientspace.info/first-boot | sudo bash
#
# It installs nothing yet: it opens a setup page on port 8844, protected by a one-time code,
# where the owner writes the domains, e-mail and password. That page then runs the installer.
set -euo pipefail

{ # the whole file is parsed before the first command runs
RAW="${CLIENTSPACE_RAW:-https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main}"
DIR=/etc/clientspace-setup
PORT=8844

[ "$(id -u)" -eq 0 ] || { echo "run as root" >&2; exit 1; }
if command -v clpctl >/dev/null 2>&1 && ls -d /home/clientspace/htdocs/*/artisan >/dev/null 2>&1; then
  echo "ClientSpace is already installed here."; exit 0
fi

export DEBIAN_FRONTEND=noninteractive
command -v python3 >/dev/null && command -v openssl >/dev/null && command -v curl >/dev/null || {
  apt-get update -qq && apt-get install -y -qq python3 openssl curl ca-certificates >/dev/null; }

install -d -m 700 "$DIR"
curl -fsSL "$RAW/scripts/setup-wizard.py" -o "$DIR/setup-wizard.py"
python3 -c 'import ast,sys; ast.parse(open(sys.argv[1]).read())' "$DIR/setup-wizard.py"
rm -f "$DIR/started" "$DIR/done"
(umask 077
 openssl rand -hex 16 > "$DIR/token"
 openssl req -x509 -newkey rsa:2048 -nodes -days 30 -subj "/CN=clientspace-setup" \
   -keyout "$DIR/key.pem" -out "$DIR/cert.pem" 2>/dev/null)

cat > /etc/systemd/system/clientspace-setup.service <<EOF
[Unit]
Description=ClientSpace first setup page
After=network-online.target
Wants=network-online.target

[Service]
ExecStart=/usr/bin/python3 $DIR/setup-wizard.py
Restart=on-failure

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable --now clientspace-setup >/dev/null 2>&1
systemctl restart clientspace-setup
if command -v ufw >/dev/null 2>&1; then ufw allow "$PORT/tcp" >/dev/null || true; fi

IP=$(curl -fsS4 --max-time 10 https://api.ipify.org || hostname -I | awk '{print $1}')
(umask 077
 printf '\nFinish the ClientSpace setup in your browser:\n\n  https://%s:%s/?t=%s\n\n(The browser warns about the certificate: it is a temporary one made on this server.)\n\n' \
   "$IP" "$PORT" "$(cat "$DIR/token")" > /root/clientspace-setup.txt)
# shown again at every SSH sign-in by root, until the installation is done
printf '#!/bin/sh\ncat /root/clientspace-setup.txt 2>/dev/null\n' > /etc/update-motd.d/99-clientspace 2>/dev/null \
  && chmod 700 /etc/update-motd.d/99-clientspace || true
cat /root/clientspace-setup.txt
exit 0
}
