<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/theme/logo-dark.png">
    <img src="public/theme/logo-light.png" alt="ClientSpace" width="320">
  </picture>
</p>

<h3 align="center">Launch your own hosting business. Automate everything.</h3>

<p align="center"><a href="https://clientspace.info">clientspace.info</a></p>

<p align="center">
  <a href="https://clientspace.info/"><b>clientspace.info</b></a> ·
  <a href="#-install">Install</a> ·
  <a href="#-screenshots">Screenshots</a> ·
  <a href="https://buymeacoffee.com/weslleyharakawa">Buy me a coffee</a>
</p>

<p align="center">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-2563eb" alt="MIT"></a>
  <img src="https://img.shields.io/badge/Laravel-13-ff2d20" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777bb4" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/CloudPanel-2-0ea5e9" alt="CloudPanel 2">
</p>

<p align="center"><b>English</b> · <a href="docs/README.es.md">Español</a> · <a href="docs/README.pt.md">Português</a> · <a href="docs/README.br.md">Português (Brasil)</a> · <a href="docs/README.fr.md">Français</a> · <a href="docs/README.de.md">Deutsch</a> · <a href="docs/README.it.md">Italiano</a> · <a href="docs/README.nl.md">Nederlands</a> · <a href="docs/README.ru.md">Русский</a> · <a href="docs/README.zh.md">中文</a></p>

---

ClientSpace Hosting is a self-hosted hosting management and billing panel. You get a client area, an admin panel, plans with due dates, automatic PHP and WordPress sites with SSL and 10 languages. Install it on your own VPS, send e-mail through Brevo or any SMTP, and keep your clients and data with you.

ClientSpace Hosting is an add-on that works on top of [CloudPanel](https://www.cloudpanel.io). CloudPanel is a free server control panel made by its own team, a separate product.

> **Your clients pay invoices online** with PayPal, and by card with Stripe in the Pro edition. A new order starts at once and is billed by invoice.

<a id="-features"></a>
## Installation notice

When it is installed or updated, ClientSpace Hosting sends to clientspace.info: its domain and version, the administrator's e-mail, the company name and country set in the panel, the versions of the system, PHP and CloudPanel, and the number of clients and sites. clientspace.info also sees the server's IP address. Nothing that identifies your customers is sent, and no passwords or keys. To turn it off, install with `CLIENTSPACE_NO_PING=1` or add that line to `.env`.

clientspace.info can also switch on a free Pro licence in an installation, or take back one it gave, with a message signed for that domain. It can do nothing else. `CLIENTSPACE_NO_GIFTS=1` in `.env` refuses it.

## Billing and e-mails

Once a day the panel creates the invoices of paid plans, sends the reminders and overdue notices, warns two days before suspending, suspends the sites of an unpaid plan and brings them back when it is paid. Each step has its own switch and number of days in **Settings > Billing & E-mails**, where the last e-mails and their errors are listed. Every e-mail carries the logo and the data of your company (**Settings > General**), in the language of who reads it; the Community edition adds a small "Powered by ClientSpace" at the bottom, and Pro does not. It needs a working SMTP account: nobody is suspended if the last notice could not be sent. In installations older than 1.0.52, automatic invoices and suspension stay as they were until you switch them on.

## Disk space

CloudPanel has no disk limit per site: one site can fill the whole server and stop all the others. ClientSpace measures the files and databases of every site every three hours and warns you in time.

- In **Hosting Plans**, fill in **Disk space (GB)**. The limit covers all the sites of a client on that plan together. Empty means unlimited, and that is how the plans you already had stay.
- **Subscriptions** shows how much each site uses, and **Servers** how full each server is. Clients see their own use in the client area.
- The client gets an e-mail at 80% and at 100%. With the plan full, they cannot add another site.
- You get an e-mail when the disk of a server reaches 80% and 95%.

It measures and warns: nothing is deleted, and a site over its limit stays online and can keep growing until you act. The limit per plan and the warnings to the client need Pro. Without Pro, or when it ends, every plan is unlimited; the limits you saved come back with Pro. Measuring the sites and the warning about a full server are free.

## A server that sets itself up (cloud-init)

ClientSpace is downloaded at the first boot, so it is always the current version.

When creating a clean Ubuntu server, paste both lines in the "user data" (cloud-init) field:

```bash
#!/bin/bash
curl -fsSL https://clientspace.info/first-boot | bash
```

Then a setup page opens on port 8844, protected by a one-time code that is shown when you sign in to the server by SSH (also in `/root/clientspace-setup.txt`). Write the domains, e-mail and password there and the installer runs. If the domain is on Cloudflare, an API token (optional, permission Zone > DNS > Edit) creates the DNS records for you; records that already exist are never changed. The page switches itself off when it is done. If the provider has its own firewall, open port 8844.

## What you get

| | |
|---|---|
| **Your clients serve themselves** | They order a plan, find their access data and change passwords without writing to you. |
| **Your whole business in one place** | Clients, plans, prices, due dates and servers, with one search for everything. |
| **Sites ready by themselves** | A new order creates the PHP or WordPress site on CloudPanel, with database and free SSL. |
| **Late payer? It runs by itself** | Invoice, reminders, a last notice and suspension go out on their own. When the client pays, the site comes back. |
| **Already have sites?** | Sync brings in what is on your CloudPanel, so you don't start from zero. |
| **Your brand, not ours** | Edit the start page of new sites and the suspension page. |
| **No site fills your server by surprise** | The panel measures the files and databases of every site and warns you before the server is full. With Pro, each plan also has its own limit. |
| **It updates itself** | New versions install on their own, with a copy of the database first, or with one click when you prefer. |
| **Each client in their language** | 10 languages in the panel and in the e-mails, picked by the visitor's country or browser. Dark and light theme. |

<a id="-pro"></a>
Community vs Pro: [clientspace.info](https://clientspace.info/#editions) · [Pro](https://clientspace.info/pro)

<a id="-screenshots"></a>
## Screenshots

<table>
<tr><td width="50%" align="center"><a href="docs/screenshots/admin-dashboard.png"><img src="docs/screenshots/admin-dashboard.png" alt="Admin dashboard"></a><br><sub>Admin dashboard</sub></td><td width="50%" align="center"><a href="docs/screenshots/admin-subscriptions.png"><img src="docs/screenshots/admin-subscriptions.png" alt="Subscriptions"></a><br><sub>Subscriptions</sub></td></tr>
<tr><td width="50%" align="center"><a href="docs/screenshots/admin-clients.png"><img src="docs/screenshots/admin-clients.png" alt="Clients"></a><br><sub>Clients</sub></td><td width="50%" align="center"><a href="docs/screenshots/admin-new-host.png"><img src="docs/screenshots/admin-new-host.png" alt="New host"></a><br><sub>New host</sub></td></tr>
<tr><td width="50%" align="center"><a href="docs/screenshots/admin-plans.png"><img src="docs/screenshots/admin-plans.png" alt="Plans"></a><br><sub>Plans</sub></td><td width="50%" align="center"><a href="docs/screenshots/home.png"><img src="docs/screenshots/home.png" alt="Home page"></a><br><sub>Home page</sub></td></tr>
<tr><td width="50%" align="center"><a href="docs/screenshots/client-dashboard.png"><img src="docs/screenshots/client-dashboard.png" alt="Client area"></a><br><sub>Client area</sub></td><td width="50%" align="center"><a href="docs/screenshots/client-site.png"><img src="docs/screenshots/client-site.png" alt="Site details"></a><br><sub>Site details</sub></td></tr>
</table>

## How it works

```
Your client  ──▶  hosting.yourdomain.com   ClientSpace   plans · subscriptions
                        │
                        ▼
                 cp.yourdomain.com        CloudPanel    sites · databases · SSL
```

ClientSpace runs on the same server as CloudPanel and asks it to create sites through a small helper with validated, limited commands.

## Requirements

| | |
|---|---|
| **Server** | A clean VPS with root access |
| **System** | Ubuntu 22.04 / 24.04 / 26.04 or Debian 12 / 13 |
| **Size** | 2 GB RAM and 10 GB disk or more |
| **DNS** | Two A records: cp. and hosting. |

<a id="-install"></a>
## Install

### 1. Point two subdomains to your VPS

Create these A records with your server's IP:

```
cp.yourdomain.com        A     xxx.x.xxx.xx
hosting.yourdomain.com   A     xxx.x.xxx.xx
*.yourdomain.com         A     xxx.x.xxx.xx
```

<b>Subdomains for your customers</b> (client.yourdomain.com): also create an <b>A</b> record named <b>*</b> pointing to the same IP, and give your domain to the installer. Without it, customers can only use their own domain.

### 2. Run one command

```bash
curl -fsSL https://clientspace.info/install | sudo bash
```

Connect over SSH as root. The installer asks for both domains and your e-mail, then installs CloudPanel and ClientSpace. If you give it a Cloudflare API token (optional), you can skip step 1: it creates the records.

Or straight from GitHub:

```bash
curl -fsSL https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main/install.sh | sudo bash
```

> Use a new server only: the installer sets up a full hosting stack.

### 3. Sign in

The password is shown once at the end. Change it after the first sign-in.

### 4. Set up your business

In ClientSpace, review the plans and prices, configure e-mail (SMTP) and add your clients. New sign-ups can order hosting on their own.

### 5. Keep it updated

In your panel, open Settings > Updates: turn on the automatic updates, or click Update now. The database is copied first. The same, as root on the server:

```bash
curl -fsSL https://clientspace.info/update | sudo bash
```

Passwords and API keys are encrypted in the database with the `APP_KEY` of your `.env` file. Keep a copy of that file with your backups: without it they cannot be read again.

## FAQ

<details><summary><b>Do I need CloudPanel first?</b></summary>

No. The installer includes it. If it is already there, it is reused.

</details>
<details><summary><b>Is it free?</b></summary>

Yes. The Community edition is free and MIT licensed. Pro is an optional subscription that adds several servers, Stripe, a disk space limit per plan, a services catalogue and white label.

</details>
<details><summary><b>Does it charge my clients?</b></summary>

Yes. Clients pay their invoices with PayPal, or by card with Stripe in the Pro edition.

</details>
<details><summary><b>Which language is the application?</b></summary>

The panel comes in 10 languages: English, Español, Português, Português (Brasil), Français, Deutsch, Italiano, Nederlands, Русский, 中文. It follows the visitor's country or browser and can be changed on any screen.

</details>
<details><summary><b>Is it part of CloudPanel?</b></summary>

No. It is an independent project.

</details>

## Questions or help

Write to us, or open an issue on GitHub.

- ✉️ [hello@clientspace.info](mailto:hello@clientspace.info)
- [X / Twitter](https://x.com/weslleyharakawa) · [LinkedIn](https://www.linkedin.com/in/weslleyharakawa) · [GitHub](https://github.com/WeslleyHarakawa)
- ❤️ [Buy me a coffee](https://buymeacoffee.com/weslleyharakawa)

## License

[MIT](LICENSE) © 2026 Weslley Harakawa

<sub>ClientSpace is independent and not affiliated with CloudPanel; that name belongs to its owner.</sub>
