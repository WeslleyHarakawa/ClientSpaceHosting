#!/usr/bin/env python3
"""First-boot page of a new ClientSpace server: asks for the domains and the administrator,
then runs the normal installer. Installed by first-boot.sh, protected by a one-time code,
and switched off once the installation succeeds. Standard library only."""
import hmac
import html
import http.server
import os
import pathlib
import re
import shlex
import socket
import ssl
import subprocess
import threading
import time
import urllib.parse
import urllib.request

DIR = pathlib.Path(os.environ.get('SETUP_DIR', '/etc/clientspace-setup'))
PORT = int(os.environ.get('SETUP_PORT', '8844'))
BIND = os.environ.get('SETUP_BIND', '0.0.0.0')
TLS = os.environ.get('SETUP_TLS', '1') == '1'
INSTALL_URL = os.environ.get('CLIENTSPACE_INSTALL_URL', 'https://clientspace.info/install')
TEST_COMMAND = os.environ.get('SETUP_TEST_COMMAND')  # tests only: runs instead of the installer
UNIT = 'clientspace-install'

DOMAIN = re.compile(r'^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$')
EMAIL = re.compile(r"^[^@\s']+@[^@\s']+\.[^@\s']+$")
LANGUAGES = ['', 'en', 'es', 'pt', 'pt_BR', 'fr', 'de', 'it', 'nl', 'ru', 'zh_CN']

test_job = None
lock = threading.Lock()


def server_ip():
    try:
        return urllib.request.urlopen('https://api.ipify.org', timeout=8).read().decode().strip()
    except OSError:
        return ''


IP = os.environ.get('SETUP_IP') or server_ip()


def token():
    try:
        return (DIR / 'token').read_text().strip()
    except OSError:
        return ''


def state():
    """idle, running, done or failed"""
    if (DIR / 'done').exists():
        return 'done'
    if not (DIR / 'started').exists():
        return 'idle'
    if TEST_COMMAND:
        running = test_job is not None and test_job.poll() is None
    else:
        running = subprocess.run(['systemctl', 'is-active', '--quiet', UNIT]).returncode == 0
    if running:
        return 'running'
    return 'done' if (DIR / 'done').exists() else 'failed'


def check(form):
    """The values for the installer, or the list of what is wrong."""
    get = lambda k: form.get(k, [''])[0].strip()
    values = {
        'PANEL_DOMAIN': get('panel').lower(), 'HOSTING_DOMAIN': get('hosting').lower(),
        'ADMIN_EMAIL': get('email'), 'ADMIN_PASSWORD': form.get('password', [''])[0],
        'BASE_DOMAIN': get('base').lower(), 'DEFAULT_COUNTRY': get('country').upper(),
        'DEFAULT_LANGUAGE': get('language'), 'CLOUDFLARE_TOKEN': get('cloudflare'),
    }
    errors = []
    for key, label in (('PANEL_DOMAIN', 'CloudPanel domain'), ('HOSTING_DOMAIN', 'ClientSpace domain')):
        if not DOMAIN.match(values[key]):
            errors.append(f'{label}: write a domain such as hosting.example.com, without https://.')
    if values['PANEL_DOMAIN'] == values['HOSTING_DOMAIN']:
        errors.append('The two domains must be different.')
    if values['BASE_DOMAIN'] and not DOMAIN.match(values['BASE_DOMAIN']):
        errors.append('Domain for customer subdomains: write it like example.com.')
    if not EMAIL.match(values['ADMIN_EMAIL']):
        errors.append('Write a valid e-mail.')
    password = values['ADMIN_PASSWORD']
    if len(password) < 10 or any(ord(c) < 32 for c in password):
        errors.append('The password needs at least 10 characters.')
    elif password != form.get('password2', [''])[0]:
        errors.append('The two passwords are different.')
    if values['DEFAULT_COUNTRY'] and not re.match(r'^[A-Z]{2}$', values['DEFAULT_COUNTRY']):
        errors.append('Country: two letters, such as PT, BR or US.')
    if values['DEFAULT_LANGUAGE'] not in LANGUAGES:
        errors.append('Pick a language from the list.')
    if not re.match(r'^[A-Za-z0-9_-]*$', values['CLOUDFLARE_TOKEN']):
        errors.append('The Cloudflare token has characters it should not have. Copy it again.')
    # with the token, the installer creates the records itself
    if not errors and IP and not values['CLOUDFLARE_TOKEN'] and get('anyway') != '1':
        for domain in (values['PANEL_DOMAIN'], values['HOSTING_DOMAIN']):
            try:
                addresses = socket.gethostbyname_ex(domain)[2]
            except OSError:
                addresses = []
            if IP not in addresses:
                errors.append(f'{domain} does not point to {IP} yet (a proxy such as Cloudflare also hides it). '
                              'Fix the DNS record, or tick "Install anyway".')
    return values, errors


def start(values):
    global test_job
    env = DIR / 'install.env'
    env.touch(mode=0o600)
    env.chmod(0o600)
    env.write_text(''.join(f'{k}={shlex.quote(v)}\n' for k, v in values.items()))
    (DIR / 'started').touch()
    d = shlex.quote(str(DIR))
    if TEST_COMMAND:
        test_job = subprocess.Popen(TEST_COMMAND, shell=True)
        return
    # its own unit: the system upgrade may restart this page without stopping the installation
    script = (f'set -a; . {d}/install.env; set +a; rm -f {d}/install.env; '
              f'curl -fsSL {shlex.quote(INSTALL_URL)} -o {d}/install.sh && bash {d}/install.sh && touch {d}/done')
    subprocess.run(['systemctl', 'reset-failed', UNIT], stderr=subprocess.DEVNULL)
    (DIR / 'install.log').unlink(missing_ok=True)
    subprocess.run(['systemd-run', f'--unit={UNIT}', '--setenv=HOME=/root',
                    f'--property=StandardOutput=append:{DIR}/install.log',
                    f'--property=StandardError=append:{DIR}/install.log',
                    '--property=UMask=0022', 'bash', '-c', script], check=True)


def log_tail():
    try:
        text = (DIR / 'install.log').read_text(errors='replace')
    except OSError:
        return ''
    return '\n'.join(re.sub(r'\x1b\[[0-9;]*m', '', text).splitlines()[-30:])


def finish():
    """Switches this page off for good once the installation is done."""
    (DIR / 'token').unlink(missing_ok=True)
    if not TEST_COMMAND:
        subprocess.run(['rm', '-f', '/etc/update-motd.d/99-clientspace', '/root/clientspace-setup.txt'])
        subprocess.run(['systemctl', 'disable', 'clientspace-setup'])
        if subprocess.run(['sh', '-c', 'command -v ufw >/dev/null']).returncode == 0:
            subprocess.run(['ufw', 'delete', 'allow', f'{PORT}/tcp'])
    os._exit(0)


CSS = '''body{margin:0;background:#0c0c0d;color:#eceae8;font:15px/1.5 system-ui,sans-serif}
main{max-width:560px;margin:0 auto;padding:40px 20px}h1{font-size:22px;margin:0 0 6px}p{color:#9a9896}
label{display:block;font-weight:600;margin-top:16px}small{display:block;color:#77757a;font-weight:400}
input,select{box-sizing:border-box;width:100%;margin-top:6px;background:#161617;color:#eceae8;border:1px solid #2c2c2f;border-radius:8px;padding:10px 12px;font:inherit}
.check{display:flex;gap:8px;align-items:center;font-weight:400}.check input{width:auto;margin:0}
button{margin-top:22px;background:#3b82f6;color:#fff;border:0;border-radius:8px;padding:12px 20px;font:inherit;font-weight:600;cursor:pointer}
.bad{border:1px solid #991b1b;background:#2a0f10;border-radius:8px;padding:10px 14px}
pre{background:#161617;border:1px solid #262628;border-radius:8px;padding:12px;overflow:auto;font-size:12px;max-height:360px}
a{color:#60a5fa}code{color:#eceae8}'''


def page(body, refresh=0):
    meta = f'<meta http-equiv="refresh" content="{refresh}">' if refresh else ''
    return (f'<!doctype html><html lang="en"><meta charset="utf-8">{meta}'
            '<meta name="viewport" content="width=device-width,initial-scale=1">'
            f'<title>ClientSpace Hosting setup</title><style>{CSS}</style><main>{body}</main></html>')


def form_page(code, form=None, errors=()):
    value = lambda k: html.escape((form or {}).get(k, [''])[0])
    error_box = ''.join(f'<div>{html.escape(e)}</div>' for e in errors)
    error_box = f'<div class="bad">{error_box}</div>' if errors else ''
    options = ''.join(f'<option value="{l}"{" selected" if value("language") == l else ""}>{l or "From the country"}</option>'
                      for l in LANGUAGES)

    def field(name, label, hint='', kind='text', required=True):
        keep = ' autocomplete="new-password"' if kind == 'password' else f' value="{value(name)}"'
        note = f'<small>{hint}</small>' if hint else ''
        return f'<label>{label}{note}<input name="{name}" type="{kind}"{keep}{" required" if required else ""}></label>'

    return page(
        '<h1>Set up ClientSpace Hosting</h1>'
        f'<p>Point two DNS <b>A records</b> at this server: <code>{html.escape(IP or "its IP address")}</code>. '
        'If your domain is on Cloudflare, write the API token below and they are created for you.</p>'
        + error_box +
        f'<form method="post" action="/?t={code}">'
        + field('panel', 'CloudPanel domain', 'For example cp.example.com')
        + field('hosting', 'ClientSpace domain', 'For example hosting.example.com')
        + field('base', 'Domain for customer subdomains (optional)',
                'For client.example.com. Without the Cloudflare token, also point *.example.com here', required=False)
        + field('cloudflare', 'Cloudflare API token (optional)',
                'Creates the DNS records and is saved in ClientSpace. Permission: Zone, DNS, Edit. '
                'Existing records are never changed', 'password', required=False)
        + field('email', 'Administrator e-mail', kind='email')
        + field('password', 'Password', 'At least 10 characters', 'password')
        + field('password2', 'Password again', kind='password')
        + field('country', 'Default country (optional)', 'Two letters, such as PT, BR or US', required=False)
        + f'<label>Language<select name="language">{options}</select></label>'
        '<label class="check"><input type="checkbox" name="anyway" value="1"> Install anyway if the DNS is not ready '
        '(no SSL certificate until it is)</label>'
        '<p><small>The installer sends the domain, the administrator e-mail and basic facts of the server to '
        'clientspace.info. CLIENTSPACE_NO_PING=1 in .env turns later notices off.</small></p>'
        '<button>Install</button></form>')


def progress_page(code):
    now = state()
    log = f'<pre>{html.escape(log_tail())}</pre>'
    if now == 'running':
        return page('<h1>Installing…</h1><p>This takes about ten minutes. You can leave this page open.</p>' + log, 5)
    if now == 'failed':
        return page('<h1>The installation stopped</h1><p class="bad">Read the last lines, fix the cause and try again.</p>'
                    + log + f'<p><a href="/?t={code}&again=1">Try again</a></p>')
    values = {}
    try:
        values = dict(line.split('=', 1) for line in (DIR / 'done.env').read_text().splitlines())
    except OSError:
        pass
    links = ''.join(f'<p>{label}: <a href="https://{html.escape(values[k])}">https://{html.escape(values[k])}</a></p>'
                    for k, label in (('HOSTING', 'ClientSpace'), ('PANEL', 'CloudPanel')) if k in values)
    return page('<h1>ClientSpace is installed</h1>' + links +
                '<p>Sign in with the e-mail and password you chose. CloudPanel user name: <code>admin</code>.</p>'
                '<p>This setup page is now switched off.</p>')


class Handler(http.server.BaseHTTPRequestHandler):
    timeout = 30

    def log_message(self, *args):
        pass  # the address holds the code

    def reply(self, body, status=200):
        data = body.encode()
        self.send_response(status)
        for name, value in (('Content-Type', 'text/html; charset=utf-8'), ('Content-Length', str(len(data))),
                            ('Cache-Control', 'no-store'), ('Referrer-Policy', 'no-referrer'),
                            ('X-Frame-Options', 'DENY')):
            self.send_header(name, value)
        self.end_headers()
        self.wfile.write(data)

    def query(self):
        url = urllib.parse.urlparse(self.path)
        query = urllib.parse.parse_qs(url.query)
        code, expected = query.get('t', [''])[0], token()
        if url.path != '/' or not expected or not hmac.compare_digest(code.encode(), expected.encode()):
            self.reply(page('<h1>Setup code needed</h1><p>Open the address shown when you sign in to the server by SSH, '
                            'or read <code>/root/clientspace-setup.txt</code>.</p>'), 403)
            return None
        return query

    def do_GET(self):
        query = self.query()
        if query is None:
            return
        code = token()
        now = state()
        if now == 'idle' or (now == 'failed' and query.get('again')):
            return self.reply(form_page(code))
        self.reply(progress_page(code))
        if now == 'done':
            threading.Timer(2, finish).start()

    def do_POST(self):
        if self.query() is None:
            return
        length = int(self.headers.get('Content-Length') or 0)
        if length > 10000:
            return self.reply(page('<h1>Too long</h1>'), 413)
        form = urllib.parse.parse_qs(self.rfile.read(length).decode('utf-8', 'replace'))
        code = token()
        with lock:
            if state() in ('running', 'done'):
                return self.reply(progress_page(code))
            values, errors = check(form)
            if errors:
                return self.reply(form_page(code, form, errors))
            (DIR / 'done.env').write_text(f"PANEL={values['PANEL_DOMAIN']}\nHOSTING={values['HOSTING_DOMAIN']}\n")
            start(values)
        self.send_response(303)
        self.send_header('Location', f'/?t={code}')
        self.end_headers()


def keep_open():
    """CloudPanel switches its own firewall on during the installation and would close this page:
    the port is opened again. An hour after the end, the page also goes away if nobody came back to it."""
    while True:
        try:
            status = subprocess.run(['ufw', 'status'], capture_output=True, text=True).stdout
            if 'Status: active' in status and f'{PORT}/tcp' not in status:
                subprocess.run(['ufw', 'allow', f'{PORT}/tcp'], capture_output=True)
        except OSError:
            pass  # no ufw (yet)
        if state() == 'done' and time.time() - (DIR / 'done').stat().st_mtime > 3600:
            finish()
        time.sleep(5)


def main():
    if not TEST_COMMAND:
        threading.Thread(target=keep_open, daemon=True).start()
    server = http.server.ThreadingHTTPServer((BIND, PORT), Handler)
    if TLS:
        context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
        context.load_cert_chain(DIR / 'cert.pem', DIR / 'key.pem')
        server.socket = context.wrap_socket(server.socket, server_side=True, do_handshake_on_connect=False)
    server.serve_forever()


if __name__ == '__main__':
    main()
