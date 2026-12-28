<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="../public/theme/logo-dark.png">
    <img src="../public/theme/logo-light.png" alt="ClientSpace" width="320">
  </picture>
</p>

<h3 align="center">Start uw eigen hostingbedrijf. Automatiseer alles.</h3>

<p align="center"><a href="https://clientspace.info">clientspace.info</a></p>

<p align="center">
  <a href="https://clientspace.info/nl/"><b>clientspace.info</b></a> ·
  <a href="#-install">Installeren</a> ·
  <a href="#-screenshots">Screenshots</a> ·
  <a href="https://buymeacoffee.com/weslleyharakawa">Trakteer me op koffie</a>
</p>

<p align="center">
  <a href="../LICENSE"><img src="https://img.shields.io/badge/license-MIT-2563eb" alt="MIT"></a>
  <img src="https://img.shields.io/badge/Laravel-13-ff2d20" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777bb4" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/CloudPanel-2-0ea5e9" alt="CloudPanel 2">
</p>

<p align="center"><a href="../README.md">English</a> · <a href="README.es.md">Español</a> · <a href="README.pt.md">Português</a> · <a href="README.br.md">Português (Brasil)</a> · <a href="README.fr.md">Français</a> · <a href="README.de.md">Deutsch</a> · <a href="README.it.md">Italiano</a> · <b>Nederlands</b> · <a href="README.ru.md">Русский</a> · <a href="README.zh.md">中文</a></p>

---

ClientSpace Hosting is een self-hosted paneel voor beheer en facturatie van hosting. Klantenportaal, beheerpaneel, pakketten met vervaldatums, automatische PHP- en WordPress-sites met SSL en 10 talen. Installeer op je eigen VPS, mail via Brevo of SMTP en houd klanten en gegevens zelf.

ClientSpace Hosting is een uitbreiding die bovenop [CloudPanel](https://www.cloudpanel.io) werkt. CloudPanel is een gratis serverbeheerpaneel van een eigen team en een apart product.

> **Uw klanten betalen facturen online** met PayPal, en in de Pro-editie per kaart via Stripe. Een nieuwe bestelling start meteen en wordt per factuur afgerekend.

<a id="-features"></a>
## Wat je krijgt

| | |
|---|---|
| **Klanten helpen zichzelf** | Ze bestellen een pakket, zien hun gegevens en wijzigen wachtwoorden zonder je te mailen. |
| **Je hele bedrijf op één plek** | Klanten, pakketten, prijzen, vervaldatums en servers, met één zoekveld. |
| **Sites die zichzelf maken** | Elke bestelling maakt de PHP- of WordPress-site in CloudPanel, met database en gratis SSL. |
| **Niet betaald? Het gaat vanzelf** | Factuur, herinneringen, laatste bericht en blokkade gaan automatisch. Betaalt de klant, dan is de site terug. |
| **Heb je al sites?** | Synchroniseren haalt binnen wat op je CloudPanel staat. |
| **Jouw merk, niet het onze** | Pas de startpagina van nieuwe sites en de blokkeerpagina aan. |
| **Geen site vult je server onverwacht** | Het paneel meet de bestanden en databases van elke site en waarschuwt je voordat de server vol is. Met Pro heeft elk pakket ook een eigen limiet. |
| **Werkt zichzelf bij** | Nieuwe versies installeren zichzelf, na een kopie van de database, of met één klik als je dat liever hebt. |
| **Elke klant in de eigen taal** | 10 talen in het paneel en de e-mails, op basis van het land of de browser van de bezoeker. Donker en licht thema. |

<a id="-pro"></a>
Community vs Pro: [clientspace.info](https://clientspace.info/nl/#editions) · [Pro](https://clientspace.info/pro)

## Schijfruimte

CloudPanel begrenst de schijf per site niet: één site kan de hele server vullen en alle andere stilleggen. ClientSpace meet elke drie uur de bestanden en databases van elke site en waarschuwt je op tijd.

- Vul in **Hosting Plans** het veld **Disk space (GB)** in. De limiet geldt voor alle sites van een klant in dat pakket samen. Leeg betekent onbeperkt, en zo blijven de pakketten die je al had.
- **Subscriptions** toont hoeveel elke site gebruikt, en **Servers** hoe vol elke server is. De klant ziet het eigen gebruik in het klantgedeelte.
- De klant krijgt een e-mail bij 80% en bij 100%. Is het pakket vol, dan kan er geen site meer bij.
- Jij krijgt een e-mail als de schijf van een server 80% en 95% bereikt.

Het meet en waarschuwt: er wordt niets verwijderd, en een site boven de limiet blijft online en kan blijven groeien tot je ingrijpt. De limiet per pakket en de waarschuwingen aan de klant vereisen Pro. Zonder Pro, of als het afloopt, zijn alle pakketten onbeperkt; opgeslagen limieten gelden weer met Pro. Het meten van de sites en de melding bij een volle server zijn gratis.

<a id="-screenshots"></a>
## Screenshots

<table>
<tr><td width="50%" align="center"><a href="screenshots/admin-dashboard.png"><img src="screenshots/admin-dashboard.png" alt="Beheerdashboard"></a><br><sub>Beheerdashboard</sub></td><td width="50%" align="center"><a href="screenshots/admin-subscriptions.png"><img src="screenshots/admin-subscriptions.png" alt="Abonnementen"></a><br><sub>Abonnementen</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-clients.png"><img src="screenshots/admin-clients.png" alt="Klanten"></a><br><sub>Klanten</sub></td><td width="50%" align="center"><a href="screenshots/admin-new-host.png"><img src="screenshots/admin-new-host.png" alt="Nieuwe hosting"></a><br><sub>Nieuwe hosting</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-plans.png"><img src="screenshots/admin-plans.png" alt="Pakketten"></a><br><sub>Pakketten</sub></td><td width="50%" align="center"><a href="screenshots/home.png"><img src="screenshots/home.png" alt="Startpagina"></a><br><sub>Startpagina</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/client-dashboard.png"><img src="screenshots/client-dashboard.png" alt="Klantenomgeving"></a><br><sub>Klantenomgeving</sub></td><td width="50%" align="center"><a href="screenshots/client-site.png"><img src="screenshots/client-site.png" alt="Sitegegevens"></a><br><sub>Sitegegevens</sub></td></tr>
</table>

## Hoe het werkt

```
Je klant  ──▶  hosting.jouwdomein.nl   ClientSpace   pakketten · abonnementen
                        │
                        ▼
                 cp.jouwdomein.nl        CloudPanel    sites · databases · SSL
```

ClientSpace draait op dezelfde server als CloudPanel en laat sites aanmaken via een klein hulpprogramma met beperkte, gecontroleerde commando's.

## Vereisten

| | |
|---|---|
| **Server** | Een schone VPS met root-toegang |
| **Systeem** | Ubuntu 22.04 / 24.04 / 26.04 of Debian 12 / 13 |
| **Grootte** | Minstens 2 GB RAM en 10 GB schijf |
| **DNS** | Twee A-records: cp. en hosting. |

<a id="-install"></a>
## Installatie

### 1. Wijs twee subdomeinen naar je VPS

Maak deze A-records met het IP-adres van je server:

```
cp.jouwdomein.nl        A     xxx.x.xxx.xx
hosting.jouwdomein.nl   A     xxx.x.xxx.xx
*.jouwdomein.nl         A     xxx.x.xxx.xx
```

<b>Subdomeinen voor je klanten</b> (klant.jouwdomein.com): maak ook een <b>A</b>-record met de naam <b>*</b> naar hetzelfde IP en geef je domein aan het installatiescript. Zonder dit kunnen klanten alleen hun eigen domein gebruiken.

### 2. Voer één commando uit

```bash
curl -fsSL https://clientspace.info/install | sudo bash
```

Verbind via SSH als root. Het installatiescript vraagt beide domeinen en je e-mail en installeert CloudPanel en ClientSpace.

Of rechtstreeks vanaf GitHub:

```bash
curl -fsSL https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main/install.sh | sudo bash
```

> Gebruik alleen een nieuwe server: het script installeert een volledige hostingstack.

### 3. Log in

Het wachtwoord wordt aan het eind één keer getoond. Wijzig het na de eerste keer inloggen.

### 4. Richt je bedrijf in

Controleer in ClientSpace pakketten en prijzen, stel e-mail (SMTP) in en voeg klanten toe. Nieuwe registraties kunnen zelf bestellen.

### 5. Houd het bij

Open in je paneel Instellingen > Updates: zet de automatische updates aan of klik op Nu bijwerken. Eerst wordt de database gekopieerd. Hetzelfde, als root op de server:

```bash
curl -fsSL https://clientspace.info/update | sudo bash
```

## FAQ

<details><summary><b>Heb ik eerst CloudPanel nodig?</b></summary>

Nee. Het script installeert het. Staat het er al, dan wordt het hergebruikt.

</details>
<details><summary><b>Is het gratis?</b></summary>

Ja. De Community-editie is gratis en heeft een MIT-licentie. Pro is een optioneel abonnement met meerdere servers, Stripe, een schijflimiet per pakket, een dienstencatalogus en white label.

</details>
<details><summary><b>Int het geld bij mijn klanten?</b></summary>

Ja. Klanten betalen hun facturen met PayPal, of per kaart via Stripe in de Pro-editie.

</details>
<details><summary><b>In welke taal is de applicatie?</b></summary>

Het paneel is er in 10 talen: English, Español, Português, Português (Brasil), Français, Deutsch, Italiano, Nederlands, Русский, 中文. Het volgt het land of de browser van de bezoeker en is op elk scherm te wijzigen.

</details>
<details><summary><b>Hoort het bij CloudPanel?</b></summary>

Nee. Het is een onafhankelijk project.

</details>

## Vragen of hulp

Mail ons of open een issue op GitHub.

- ✉️ [hello@clientspace.info](mailto:hello@clientspace.info)
- [X / Twitter](https://x.com/weslleyharakawa) · [LinkedIn](https://www.linkedin.com/in/weslleyharakawa) · [GitHub](https://github.com/WeslleyHarakawa)
- ❤️ [Trakteer me op koffie](https://buymeacoffee.com/weslleyharakawa)

## Licentie

[MIT](../LICENSE) © 2026 Weslley Harakawa

<sub>ClientSpace is onafhankelijk en niet verbonden aan CloudPanel; de naam is van zijn eigenaar.</sub>
