<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="../public/theme/logo-dark.png">
    <img src="../public/theme/logo-light.png" alt="ClientSpace" width="320">
  </picture>
</p>

<h3 align="center">Avvia la tua attività di hosting. Automatizza tutto.</h3>

<p align="center"><a href="https://clientspace.info">clientspace.info</a></p>

<p align="center">
  <a href="https://clientspace.info/it/"><b>clientspace.info</b></a> ·
  <a href="#-install">Installa</a> ·
  <a href="#-screenshots">Schermate</a> ·
  <a href="https://buymeacoffee.com/weslleyharakawa">Offrimi un caffè</a>
</p>

<p align="center">
  <a href="../LICENSE"><img src="https://img.shields.io/badge/license-MIT-2563eb" alt="MIT"></a>
  <img src="https://img.shields.io/badge/Laravel-13-ff2d20" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777bb4" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/CloudPanel-2-0ea5e9" alt="CloudPanel 2">
</p>

<p align="center"><a href="../README.md">English</a> · <a href="README.es.md">Español</a> · <a href="README.pt.md">Português</a> · <a href="README.br.md">Português (Brasil)</a> · <a href="README.fr.md">Français</a> · <a href="README.de.md">Deutsch</a> · <b>Italiano</b> · <a href="README.nl.md">Nederlands</a> · <a href="README.ru.md">Русский</a> · <a href="README.zh.md">中文</a></p>

---

ClientSpace Hosting è un pannello self-hosted per gestire e fatturare hosting. Area clienti, amministrazione, piani con scadenze, siti PHP e WordPress automatici con SSL e 10 lingue. Installalo sul tuo VPS, invia e-mail con Brevo o qualsiasi SMTP e tieni clienti e dati con te.

ClientSpace Hosting è un componente aggiuntivo che funziona sopra [CloudPanel](https://www.cloudpanel.io). CloudPanel è un pannello di controllo server gratuito, realizzato dal proprio team; è un prodotto separato.

> **I tuoi clienti pagano le fatture online** con PayPal e, nell'edizione Pro, con carta tramite Stripe. Un nuovo ordine parte subito e viene fatturato.

<a id="-features"></a>
## Cosa include

| | |
|---|---|
| **I clienti fanno da soli** | Ordinano un piano, vedono gli accessi e cambiano password senza scriverti. |
| **Tutta l'attività in un posto** | Clienti, piani, prezzi, scadenze e server, con un'unica ricerca. |
| **Siti creati da soli** | Ogni ordine crea il sito PHP o WordPress su CloudPanel, con database e SSL gratuito. |
| **Non paga? Fa tutto da solo** | Fattura, promemoria, ultimo avviso e sospensione partono da soli. Quando il cliente paga, il sito torna. |
| **Hai già dei siti?** | La sincronizzazione importa ciò che è sul tuo CloudPanel. |
| **Il tuo marchio, non il nostro** | Modifica la home dei nuovi siti e la pagina di sospensione. |
| **Nessun sito riempie il server a sorpresa** | Il pannello misura file e database di ogni sito e ti avvisa prima che il server sia pieno. Con Pro ogni piano ha anche il suo limite. |
| **Si aggiorna da solo** | Le nuove versioni si installano da sole, dopo una copia del database, o con un clic se preferisci. |
| **Ogni cliente nella sua lingua** | 10 lingue nel pannello e nelle e-mail, in base al paese o al browser del visitatore. Tema scuro e chiaro. |

<a id="-pro"></a>
Community vs Pro: [clientspace.info](https://clientspace.info/it/#editions) · [Pro](https://clientspace.info/pro)

## Spazio su disco

CloudPanel non limita il disco di ogni sito: uno solo può riempire tutto il server e fermare gli altri. ClientSpace misura i file e i database di ogni sito ogni tre ore e ti avvisa in tempo.

- In **Hosting Plans**, compila **Disk space (GB)**. Il limite vale per tutti i siti di un cliente in quel piano insieme. Vuoto significa illimitato, e così restano i piani che avevi già.
- **Subscriptions** mostra quanto occupa ogni sito, e **Servers** quanto è pieno ogni server. Il cliente vede il proprio uso nell'area clienti.
- Il cliente riceve un'e-mail all'80% e al 100%. Con il piano pieno non può aggiungere un altro sito.
- Tu ricevi un'e-mail quando il disco di un server arriva all'80% e al 95%.

Misura e avvisa: nulla viene eliminato, e un sito oltre il limite resta online e può continuare a crescere finché non intervieni. Il limite per piano e gli avvisi al cliente richiedono Pro. Senza Pro, o quando finisce, tutti i piani sono illimitati; i limiti salvati tornano con Pro. La misurazione dei siti e l'avviso di server pieno sono gratuiti.

<a id="-screenshots"></a>
## Schermate

<table>
<tr><td width="50%" align="center"><a href="screenshots/admin-dashboard.png"><img src="screenshots/admin-dashboard.png" alt="Dashboard admin"></a><br><sub>Dashboard admin</sub></td><td width="50%" align="center"><a href="screenshots/admin-subscriptions.png"><img src="screenshots/admin-subscriptions.png" alt="Abbonamenti"></a><br><sub>Abbonamenti</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-clients.png"><img src="screenshots/admin-clients.png" alt="Clienti"></a><br><sub>Clienti</sub></td><td width="50%" align="center"><a href="screenshots/admin-new-host.png"><img src="screenshots/admin-new-host.png" alt="Nuovo hosting"></a><br><sub>Nuovo hosting</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-plans.png"><img src="screenshots/admin-plans.png" alt="Piani"></a><br><sub>Piani</sub></td><td width="50%" align="center"><a href="screenshots/home.png"><img src="screenshots/home.png" alt="Pagina iniziale"></a><br><sub>Pagina iniziale</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/client-dashboard.png"><img src="screenshots/client-dashboard.png" alt="Area clienti"></a><br><sub>Area clienti</sub></td><td width="50%" align="center"><a href="screenshots/client-site.png"><img src="screenshots/client-site.png" alt="Dettagli del sito"></a><br><sub>Dettagli del sito</sub></td></tr>
</table>

## Come funziona

```
Il tuo cliente  ──▶  hosting.tuodominio.com   ClientSpace   piani · abbonamenti
                        │
                        ▼
                 cp.tuodominio.com        CloudPanel    siti · database · SSL
```

ClientSpace gira sullo stesso server di CloudPanel e gli chiede di creare i siti tramite un piccolo programma con comandi limitati e verificati.

## Requisiti

| | |
|---|---|
| **Server** | Un VPS pulito con accesso root |
| **Sistema** | Ubuntu 22.04 / 24.04 / 26.04 o Debian 12 / 13 |
| **Risorse** | 2 GB di RAM e 10 GB di disco o più |
| **DNS** | Due record A: cp. e hosting. |

<a id="-install"></a>
## Installazione

### 1. Punta due sottodomini al tuo VPS

Crea questi record A con l'IP del tuo server:

```
cp.tuodominio.com        A     xxx.x.xxx.xx
hosting.tuodominio.com   A     xxx.x.xxx.xx
*.tuodominio.com         A     xxx.x.xxx.xx
```

<b>Sottodomini per i tuoi clienti</b> (cliente.tuodominio.com): crea anche un record <b>A</b> con nome <b>*</b> verso lo stesso IP e indica il tuo dominio all'installer. Senza, i clienti possono usare solo il proprio dominio.

### 2. Esegui un comando

```bash
curl -fsSL https://clientspace.info/install | sudo bash
```

Collegati via SSH come root. L'installer chiede i due domini e la tua e-mail, poi installa CloudPanel e ClientSpace.

Oppure direttamente da GitHub:

```bash
curl -fsSL https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main/install.sh | sudo bash
```

> Usa solo un server nuovo: l'installer configura uno stack di hosting completo.

### 3. Accedi

La password viene mostrata una sola volta alla fine. Cambiala dopo il primo accesso.

### 4. Configura la tua attività

In ClientSpace controlla piani e prezzi, configura l'e-mail (SMTP) e aggiungi i clienti. I nuovi iscritti possono ordinare da soli.

### 5. Tienilo aggiornato

Nel pannello, apri Impostazioni > Aggiornamenti: attiva gli aggiornamenti automatici o fai clic su Aggiorna ora. Prima viene copiato il database. Lo stesso, come root sul server:

```bash
curl -fsSL https://clientspace.info/update | sudo bash
```

## FAQ

<details><summary><b>Serve avere già CloudPanel?</b></summary>

No. L'installer lo include. Se c'è già, viene riutilizzato.

</details>
<details><summary><b>È gratis?</b></summary>

Sì. L'edizione Community è gratuita e ha licenza MIT. Pro è un abbonamento facoltativo che aggiunge più server, Stripe, limite di spazio su disco per piano, catalogo servizi e white label.

</details>
<details><summary><b>Addebita i miei clienti?</b></summary>

Sì. I clienti pagano le fatture con PayPal o, nell'edizione Pro, con carta tramite Stripe.

</details>
<details><summary><b>In che lingua è l'applicazione?</b></summary>

Il pannello è disponibile in 10 lingue: English, Español, Português, Português (Brasil), Français, Deutsch, Italiano, Nederlands, Русский, 中文. Segue il paese o il browser del visitatore e si cambia da qualsiasi schermata.

</details>
<details><summary><b>Fa parte di CloudPanel?</b></summary>

No. È un progetto indipendente.

</details>

## Domande o aiuto

Scrivici o apri una issue su GitHub.

- ✉️ [hello@clientspace.info](mailto:hello@clientspace.info)
- [X / Twitter](https://x.com/weslleyharakawa) · [LinkedIn](https://www.linkedin.com/in/weslleyharakawa) · [GitHub](https://github.com/WeslleyHarakawa)
- ❤️ [Offrimi un caffè](https://buymeacoffee.com/weslleyharakawa)

## Licenza

[MIT](../LICENSE) © 2026 Weslley Harakawa

<sub>ClientSpace è indipendente e non è affiliato a CloudPanel; il nome appartiene al suo proprietario.</sub>
