# Changelog

What changed in each version of ClientSpace Hosting.

Version numbers: each release adds one to the last number (1.0.5, 1.0.6, …, 1.0.99, then 1.1.0).
Create a release with `python scripts/release.py "What changed"`.

## 1.0.70 · 2026-12-28
- The installer and the setup page accept a Cloudflare API token (optional): the DNS records are created for you and the token is saved encrypted. Existing records are never changed

## 1.0.69 · 2026-12-28
- Passwords and API keys are encrypted in the database: Cloudflare, mail server, PayPal, Stripe, sites, databases and CloudPanel users. What was already saved is converted by the update
- The settings pages no longer carry the saved passwords
- The VPS image and its scripts were removed

## 1.0.68 · 2026-12-28
- Ubuntu is now the base of the image for VPS providers and of its guide; the Debian image is no longer offered

## 1.0.67 · 2026-12-28
- The free trial of Pro is gone: Pro starts with a licence key from clientspace.info/pro

## 1.0.66 · 2026-12-28
- Limiting the disk space of each plan is now part of Pro. Without Pro every plan is unlimited; saved limits come back with Pro. The size of each site and the warning about a full server stay free
- A second VPS that needs Pro can be removed from the panel: only the access is removed, the sites stay online on that VPS
- The confirmations before deleting are shown in your language

## 1.0.65 · 2026-12-28
- Brazilian Portuguese is shown simply as BR: in the language button, in the address (?lang=br) and in the installer. Old links keep working.
- The guides in ten languages now describe the automatic updates and the current names of the two domains.

## 1.0.64 · 2026-12-28
- Dark is the default theme of every page, for visitors, clients and administrators. The light theme is still one click away.
- The language follows the country of the visitor (behind Cloudflare), then the browser. The language picked in the menu and the default language set in the panel still win.

## 1.0.63 · 2026-12-28
- VPS image that sets ClientSpace up by itself, with scripts to build it or to prepare a snapshot
- Setup page of new servers: it stays reachable when CloudPanel switches its firewall on, and closes by itself an hour after the end
- README: the cloud-init text needs its first line, #!/bin/bash

## 1.0.62 · 2026-12-28
- Free edition: every server other than the one of the panel is locked, with its hostings, data and actions, until Pro is active
- A server that needs Pro can no longer be the primary one
- Hosting page: both columns end on the same line and the credentials document scrolls in its own box

## 1.0.61 · 2026-12-28
- Credentials document: always the same complete layout, translated to the language of the panel
- Hosting page: the client's CloudPanel login, and the client name opens their page
- Imported sites: root folder, database and CloudPanel login are read by themselves
- A password you already know can be saved in the panel without changing it on the server

## 1.0.60 · 2026-12-28
- The panel shows its edition next to the version: Community Edition or PRO
- The user menu shows the plan: Community with a button to subscribe to Pro, or the state of the Pro subscription
- Settings > Licence shows the billing of Pro: plan, amount, next payment, payment method and payments

## 1.0.59 · 2026-12-28
- When a Pro licence ends, the menu and settings show the Pro pages as locked instead of open
- Pages of the administration panel never get wider than the screen, and the buttons of every table fit on small laptops

## 1.0.58 · 2026-12-28
- The page of a hosting is now a complete record: status, plan, due date, disk, client, invoices, accesses, database and WordPress
- The credentials document follows the language of the panel, uses the domain as project and leaves out what is not known
- The address of CloudPanel and phpMyAdmin in that document is the real one of the installation
- Imported sites show what they run and its version (PHP, Laravel, WordPress, Node.js, Python...), read from CloudPanel
- When the password of an imported site is not known the panel says so, and the administrator can set a new one
- Without ClientSpace Pro a second server is shown as locked and cannot receive new sites

## 1.0.57 · 2026-12-28
- Disk space per plan: set the GB in Hosting Plans; empty means unlimited, and existing plans stay unlimited
- The files and databases of every site are measured every three hours, with usage bars for you and for the client
- The client gets an e-mail at 80% and 100% of the plan, and you get one when the disk of a server reaches 80% and 95%
- With the plan full the client cannot add another site; nothing is deleted or blocked
- Phones: the site page of the client and the buttons above the subscriptions list fit the screen

## 1.0.56 · 2026-12-28
- Security: an order can never touch, change or delete a site that already belongs to somebody else in CloudPanel; site folders are only changed as the site user
- Security: a new password ends every other session, password links always use the panel's own address, and messages never run code
- A double click sends a form once, and the same order twice is one order
- Sign-in, password and form errors now come in all ten languages
- Suspension cannot be avoided by the client, and a last notice sent again gives its days again
- Payments: currencies without cents work with PayPal; monthly income counts only who is charged
- Settings, plans, servers and clients check what is typed; a server with sites is not deleted; deleting many sites says which ones stayed
- Cloudflare: accounts with more than 50 domains work

## 1.0.55 · 2026-12-28
- New design for every e-mail: the logo and data of your company, a table with the numbers, a button, and a layout for phones
- Password reset, e-mail confirmation and the SMTP test use the same design, in the language of who reads them
- The Community edition adds a small Powered by ClientSpace at the bottom; with Pro the e-mails to your clients never name the product
- Settings > Billing and e-mails shows how your e-mails look
- A failure of the mail server no longer breaks the forgotten password page

## 1.0.54 · 2026-12-28
- After paying with PayPal or Stripe, thank you is shown only when the money arrived. A payment still being confirmed says so, instead of failed, so nobody pays twice.
- Clients cannot order the panel's own domain, names such as admin, cp or mail on your shared domain, or a name under another client's site.
- The tests also run on MySQL.

## 1.0.53 · 2026-12-28
- The table on the dashboard scrolls inside its box on a phone.

## 1.0.52 · 2026-12-28
- Billing runs by itself: invoice, reminder, two overdue notices, a last notice, suspension and return to service after payment, with e-mails to clients and administrators. Settings > Billing & E-mails has the switches, the days and the last e-mails.
- The first month of a paid plan is now charged, when the site is ready. A hosting that failed to install is not charged.
- Automatic invoices and suspension start switched on in new installations. In existing ones they stay as they were.
- Password changes for the site user and the database now really change them on the server; before, the panel said so without doing it.
- Reverse proxy, Node.js and Python sites can be suspended too. Nothing is shown as suspended, reactivated or deleted unless the server did it.
- The order form keeps to the site types, PHP versions and limits of the plan, and refuses internal addresses.
- The administration panel works on a phone, with a menu that slides in.
- The dashboard shows what needs attention: overdue invoices, failed sites, e-mails that did not go out.
- clientspace.info can switch on a free Pro licence without pasting a key. CLIENTSPACE_NO_GIFTS=1 refuses it.
- Portuguese from Portugal reviewed.

## 1.0.51 · 2026-12-28
- The README keeps its original description under the new headline.

## 1.0.50 · 2026-12-28
- New presentation of the project in the README, in 10 languages.

## 1.0.49 · 2026-12-28
- Community manages the server the panel runs on. Connecting other CloudPanel servers and the services catalogue now come entirely with the Pro module.
- The Pro module checks its signed licence by itself, and the licence settings can no longer be changed in .env.
- When a server is out of reach, the panel says so and no longer shows a password as changed or a site as suspended.

## 1.0.48 · 2026-12-28
- The licence check always uses the server's IPv4 address when there is one.

## 1.0.47 · 2026-12-28
- Settings > Licence explains that a Pro key works on one installation (one domain and one IP address) and warns when the last licence check failed.

## 1.0.46 · 2026-12-28
- Community and Pro editions: Settings > Licence activates a key from clientspace.info/pro, without reinstalling.
- Pro adds several servers, Stripe payments for invoices, the services catalogue and white label. Servers and services you already have stay.
- Community keeps one server, PayPal, and unlimited clients, plans, subscriptions and invoices.
- Payment settings show only the gateways that work: PayPal and, with Pro, Stripe.
- Pages edited in Settings > Pages templates no longer stop an update.

## 1.0.45 · 2026-12-28
- Ready-made servers: a first-boot setup page asks for the domains and the administrator and runs the installer.

## 1.0.44 · 2026-12-28
- The repository holds the product only, in its latest version.

## 1.0.43 · 2026-12-27
- The installation notice now also sends the administrator e-mail, company, country, system versions and the number of clients and sites. CLIENTSPACE_NO_PING=1 in .env turns it off.

## 1.0.42 · 2026-12-27
- Installing or updating now sends the domain and version to clientspace.info (CLIENTSPACE_NO_PING=1 turns it off).

## 1.0.41 · 2026-12-27
- Only the product is in the repository. update.sh follows a rewritten history.

## 1.0.40 · 2026-12-27
- Scrollbars take the colours of the theme, also inside the page editor.

## 1.0.39 · 2026-12-27
- Plan options turn blue only while they are ticked.

## 1.0.38 · 2026-12-27
- Each plan can choose the server its hostings are created on; the primary server is suggested.

## 1.0.37 · 2026-12-27
- Sync with CloudPanel now runs by itself: after a server is added or edited and every time the dashboard is opened, without blocking the page.

## 1.0.36 · 2026-12-27
- Dashboard cards open the list behind each figure, including a new page showing what makes up the MRR.

## 1.0.35 · 2026-12-27
- Progress bar while a hosting is created; it only says done when the address answers. Subdomains can no longer be created on the wrong server, and any client can have hostings on any server.

## 1.0.34 · 2026-12-27
- Server test no longer fails when the general Cloudflare token belongs to other domains.

## 1.0.33 · 2026-12-27
- Servers: Test connection with a checklist, Make primary on the edit page, Find my domains from a Cloudflare token; the token in Settings is now used.

## 1.0.32 · 2026-12-27
- Hostings on a second CloudPanel server are now created and managed on that server, over an SSH key; root is required.

## 1.0.31 · 2026-12-27
- Add Server now says why it failed and keeps what was typed.

## 1.0.30 · 2026-12-27
- Addresses follow the country: list of states and provinces, and the postal code under its local name (ZIP, CEP, Postcode, CAP, PLZ).

## 1.0.29 · 2026-12-27
- Clients can pay invoices with PayPal; payment keys one per line; saving settings no longer switches gateways off.

## 1.0.28 · 2026-12-27
- Services can also be billed weekly, quarterly or every 6 months.

## 1.0.27 · 2026-12-27
- Dutch menu name on one line.

## 1.0.26 · 2026-12-27
- Plans & Services: register the services you sell, with ready examples, and add them to invoices.

## 1.0.25 · 2026-12-27
- Invoices with a total of zero are allowed (free services).

## 1.0.24 · 2026-12-27
- New invoice is filled in with the client's services; a month charged this way is not generated again.

## 1.0.23 · 2026-12-27
- Side menu names fit on one line in every language.

## 1.0.22 · 2026-12-27
- Site types, plan form and the Cloudflare help translated.

## 1.0.21 · 2026-12-27
- Saving a default language switches the panel to it at once; a few more texts translated.

## 1.0.20 · 2026-12-27
- Default country suggests currency, date format and language; new default language; the installer asks for country and language; prices show the chosen currency.

## 1.0.19 · 2026-12-27
- Company country typed as text is recognised; phone numbers are saved with the dialing code shown.

## 1.0.18 · 2026-12-27
- Password fields are hidden by default, with a button to show them.

## 1.0.17 · 2026-12-27
- Country lists with every country, in your language, with flags and search; phone with dialing code; show/hide button on password fields.

## 1.0.16 · 2026-12-27
- Invoices: monthly invoices per client and plan, manual invoices, company data and logo, print or PDF, client area with its own invoices.

## 1.0.15 · 2026-12-27
- Examples in the forms use example.com.

## 1.0.14 · 2026-12-27
- Tables: the "Show" selector moved to the bar below the table, next to the totals and pages.

## 1.0.13 · 2026-12-27
- Fix: error 500 on every admin page introduced in 1.0.12.

## 1.0.12 · 2026-12-27
- Side menu: only one group stays open at a time.

## 1.0.11 · 2026-12-27
- Company data and logo in Settings > General, shown at the top of the credentials document.

## 1.0.10 · 2026-12-27
- Version number under the logo has more space and reads "version x.y.z".

## 1.0.9 · 2026-12-27
- Deleting a plan moves its sites and redirects to a free plan (or the one you choose) instead of failing.

## 1.0.8 · 2026-12-27
- Version number shown under the logo.

## 1.0.7 · 2026-12-27
- Page templates are edited in a visual editor, with an HTML view for the code.

## 1.0.6 · 2026-12-27
- Version shown at the bottom of the side menu.

## 1.0.5 · 2026-12-27
- Plans set how many sites and how many redirects each client gets. Empty means unlimited.
- Clients see how much of each plan they use, and cannot go over it.
- A plan is charged once per client, not once per domain: MRR and due dates follow.

## 1.0.4 · 2026-12-27
- New site type "Redirect": send a domain to another address, with SSL. Available to the admin and, when the plan allows it, to clients. The target can be changed later.
- The country picker shows flag images (Windows does not draw flag emoji).

## 1.0.3 · 2026-12-27
- Admin tables use the whole width of the screen.
- Action buttons use two columns only where there are four of them (hosts and servers).
- "Sync with CP" button on the dashboard: one click imports every site that exists in CloudPanel but not in ClientSpace, under the administrator and a free plan when there is one.

## 1.0.2 · 2026-12-27
- Host lists show the server IP under the domain, in one "Domain / Server" column.
- Orphan Hosts page: see the sites that exist in CloudPanel but not in ClientSpace, choose client and plan, and import the ones you select.
- The CloudPanel address itself is never offered for import.
- Imported sites keep their type (PHP, WordPress, Node.js, static, Python, reverse proxy).

## 1.0.1 · 2026-12-27
- Action buttons in admin lists are arranged in two columns, so the tables are narrower.
- All six CloudPanel site types for admin and client: WordPress, PHP, Node.js, static HTML, Python and reverse proxy.
- PHP, Node.js and Python versions match what CloudPanel offers.
- App port field for Node.js and Python sites.
- Templates and versions are read from the CloudPanel that ClientSpace is connected to.
- A site that CloudPanel fails to create is now marked as Failed instead of Active.
- Version number and this changelog.
- Updates page in the admin panel: check, update now, automatic updates and database backup.

## 1.0.0 · 2026-12-27
- First public release: hosting plans, clients, subscriptions and site provisioning on CloudPanel.
- Safer installer for servers that already have CloudPanel; MySQL 8.0 on Ubuntu 22.04.
- E-mail uses the SMTP settings from the admin panel.
- Panel, website, README and installation guide in 10 languages.
- MCP server so AI assistants can read the install instructions.
- Credits footer on every page.
- The installer asks for the administrator password and can set up customer subdomains.
- Sharp screenshots, real Cloudflare screenshot in the install guide, Brevo suggested for e-mail.
- Sign-in screens: space above the logo; language and theme buttons aligned.
- Documentation: link to Cloudflare, blue outline on the selected system, clearer example addresses (cp. and hosting.).
- The landing page introduces ClientSpace Hosting before CloudPanel.
- PHP templates use CloudPanel's names: Laravel 13, Mautic 7 and Nextcloud 34.
