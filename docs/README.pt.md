<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="../public/theme/logo-dark.png">
    <img src="../public/theme/logo-light.png" alt="ClientSpace" width="320">
  </picture>
</p>

<h3 align="center">Lance o seu próprio negócio de alojamento. Automatize tudo.</h3>

<p align="center"><a href="https://clientspace.info">clientspace.info</a></p>

<p align="center">
  <a href="https://clientspace.info/pt/"><b>clientspace.info</b></a> ·
  <a href="#-install">Instalar</a> ·
  <a href="#-screenshots">Capturas</a> ·
  <a href="https://buymeacoffee.com/weslleyharakawa">Pague-me um café</a>
</p>

<p align="center">
  <a href="../LICENSE"><img src="https://img.shields.io/badge/license-MIT-2563eb" alt="MIT"></a>
  <img src="https://img.shields.io/badge/Laravel-13-ff2d20" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777bb4" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/CloudPanel-2-0ea5e9" alt="CloudPanel 2">
</p>

<p align="center"><a href="../README.md">English</a> · <a href="README.es.md">Español</a> · <b>Português</b> · <a href="README.br.md">Português (Brasil)</a> · <a href="README.fr.md">Français</a> · <a href="README.de.md">Deutsch</a> · <a href="README.it.md">Italiano</a> · <a href="README.nl.md">Nederlands</a> · <a href="README.ru.md">Русский</a> · <a href="README.zh.md">中文</a></p>

---

O ClientSpace Hosting é um painel auto-alojado de gestão e faturação de alojamento. Tem área de cliente, painel de administração, planos com vencimento, sites PHP e WordPress automáticos com SSL e 10 idiomas. Instale-o no seu VPS, envie e-mail pelo Brevo ou qualquer SMTP e fique com os seus clientes e dados.

O ClientSpace Hosting é um complemento que funciona em cima do [CloudPanel](https://www.cloudpanel.io). O CloudPanel é um painel de controlo de servidores gratuito, feito pela sua própria equipa; é um produto à parte.

> **Os seus clientes pagam as faturas online** com PayPal, e com cartão através do Stripe na edição Pro. Uma encomenda nova começa de imediato e é cobrada por fatura.

<a id="-features"></a>
## O que inclui

| | |
|---|---|
| **Os clientes servem-se sozinhos** | Encomendam um plano, veem os acessos e mudam palavras-passe sem lhe escrever. |
| **O negócio todo num só lugar** | Clientes, planos, preços, vencimentos e servidores, com uma única pesquisa. |
| **Sites criados sozinhos** | Cada encomenda cria o site PHP ou WordPress no CloudPanel, com base de dados e SSL grátis. |
| **Alguém não paga? Trata-se sozinho** | Fatura, lembretes, último aviso e suspensão saem sozinhos. Quando o cliente paga, o site volta. |
| **Já tem sites?** | A sincronização traz o que está no seu CloudPanel: não começa do zero. |
| **A sua marca, não a nossa** | Edite a página inicial dos sites novos e a de suspensão. |
| **Nenhum site enche o servidor sem avisar** | O painel mede os ficheiros e as bases de dados de cada site e avisa-o antes de o servidor encher. Com o Pro, cada plano tem também o seu limite. |
| **Atualiza-se sozinho** | As versões novas instalam-se sozinhas, com cópia prévia da base de dados, ou com um clique se preferir. |
| **Cada cliente na sua língua** | 10 idiomas no painel e nos e-mails, conforme o país ou o navegador do visitante. Tema escuro e claro. |

<a id="-pro"></a>
Community vs Pro: [clientspace.info](https://clientspace.info/pt/#editions) · [Pro](https://clientspace.info/pro)

## Espaço em disco

O CloudPanel não limita o disco de cada site: um só site pode encher o servidor inteiro e parar todos os outros. O ClientSpace mede os ficheiros e as bases de dados de cada site de três em três horas e avisa a tempo.

- Em **Hosting Plans**, preencha **Disk space (GB)**. O limite vale para todos os sites de um cliente nesse plano em conjunto. Vazio significa ilimitado, e é assim que ficam os planos que já tinha.
- **Subscriptions** mostra quanto ocupa cada site, e **Servers** mostra a ocupação de cada servidor. O cliente vê o seu uso na área de cliente.
- O cliente recebe um e-mail aos 80% e aos 100%. Com o plano cheio, não pode adicionar outro site.
- Recebe um e-mail quando o disco de um servidor chega aos 80% e aos 95%.

Mede e avisa: nada é apagado, e um site acima do limite continua online e pode continuar a crescer até que intervenha. O limite por plano e os avisos ao cliente precisam do Pro. Sem o Pro, ou quando ele termina, todos os planos ficam ilimitados; os limites guardados voltam com o Pro. Medir os sites e o aviso de servidor cheio são grátis.

<a id="-screenshots"></a>
## Capturas

<table>
<tr><td width="50%" align="center"><a href="screenshots/admin-dashboard.png"><img src="screenshots/admin-dashboard.png" alt="Painel de administração"></a><br><sub>Painel de administração</sub></td><td width="50%" align="center"><a href="screenshots/admin-subscriptions.png"><img src="screenshots/admin-subscriptions.png" alt="Subscrições"></a><br><sub>Subscrições</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-clients.png"><img src="screenshots/admin-clients.png" alt="Clientes"></a><br><sub>Clientes</sub></td><td width="50%" align="center"><a href="screenshots/admin-new-host.png"><img src="screenshots/admin-new-host.png" alt="Novo alojamento"></a><br><sub>Novo alojamento</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-plans.png"><img src="screenshots/admin-plans.png" alt="Planos"></a><br><sub>Planos</sub></td><td width="50%" align="center"><a href="screenshots/home.png"><img src="screenshots/home.png" alt="Página inicial"></a><br><sub>Página inicial</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/client-dashboard.png"><img src="screenshots/client-dashboard.png" alt="Área de cliente"></a><br><sub>Área de cliente</sub></td><td width="50%" align="center"><a href="screenshots/client-site.png"><img src="screenshots/client-site.png" alt="Dados do site"></a><br><sub>Dados do site</sub></td></tr>
</table>

## Como funciona

```
O seu cliente  ──▶  hosting.oseudominio.com   ClientSpace   planos · subscrições
                        │
                        ▼
                 cp.oseudominio.com        CloudPanel    sites · bases de dados · SSL
```

O ClientSpace corre no mesmo servidor que o CloudPanel e pede-lhe a criação dos sites através de um pequeno auxiliar com comandos limitados e validados.

## Requisitos

| | |
|---|---|
| **Servidor** | Um VPS limpo com acesso root |
| **Sistema** | Ubuntu 22.04 / 24.04 / 26.04 ou Debian 12 / 13 |
| **Dimensão** | 2 GB de RAM e 10 GB de disco ou mais |
| **DNS** | Dois registos A: cp. e hosting. |

<a id="-install"></a>
## Instalação

### 1. Aponte dois subdomínios para o seu VPS

Crie estes registos A com o IP do seu servidor:

```
cp.oseudominio.com        A     xxx.x.xxx.xx
hosting.oseudominio.com   A     xxx.x.xxx.xx
*.oseudominio.com         A     xxx.x.xxx.xx
```

<b>Subdomínios para os seus clientes</b> (cliente.oseudominio.com): crie também um registo <b>A</b> com o nome <b>*</b> para o mesmo IP e indique o seu domínio ao instalador. Sem isso, os clientes só podem usar o próprio domínio.

### 2. Execute um comando

```bash
curl -fsSL https://clientspace.info/install | sudo bash
```

Ligue-se por SSH como root. O instalador pede os dois domínios e o seu e-mail, e instala o CloudPanel e o ClientSpace.

Ou diretamente do GitHub:

```bash
curl -fsSL https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main/install.sh | sudo bash
```

> Use apenas um servidor novo: o instalador monta uma stack de alojamento completa.

### 3. Inicie sessão

A palavra-passe é mostrada uma vez no fim. Altere-a após o primeiro acesso.

### 4. Configure o seu negócio

No ClientSpace, reveja planos e preços, configure o e-mail (SMTP) e adicione os seus clientes. Quem se registar pode contratar alojamento sozinho.

### 5. Mantenha-o atualizado

No seu painel, abra Definições > Atualizações: ligue as atualizações automáticas ou clique em Atualizar agora. Antes é feita uma cópia da base de dados. O mesmo, como root no servidor:

```bash
curl -fsSL https://clientspace.info/update | sudo bash
```

## FAQ

<details><summary><b>Preciso de ter o CloudPanel antes?</b></summary>

Não. O instalador inclui-o. Se já existir, é reutilizado.

</details>
<details><summary><b>É grátis?</b></summary>

Sim. A edição Community é grátis e tem licença MIT. O Pro é uma subscrição opcional que acrescenta vários servidores, Stripe, limite de espaço em disco por plano, catálogo de serviços e marca própria.

</details>
<details><summary><b>Cobra aos meus clientes?</b></summary>

Sim. Os clientes pagam as faturas com PayPal, ou com cartão através do Stripe na edição Pro.

</details>
<details><summary><b>Em que língua está a aplicação?</b></summary>

O painel está em 10 idiomas: English, Español, Português, Português (Brasil), Français, Deutsch, Italiano, Nederlands, Русский, 中文. Segue o país ou o navegador do visitante e pode ser mudado em qualquer ecrã.

</details>
<details><summary><b>Faz parte do CloudPanel?</b></summary>

Não. É um projeto independente.

</details>

## Dúvidas ou ajuda

Escreva-nos ou abra uma issue no GitHub.

- ✉️ [hello@clientspace.info](mailto:hello@clientspace.info)
- [X / Twitter](https://x.com/weslleyharakawa) · [LinkedIn](https://www.linkedin.com/in/weslleyharakawa) · [GitHub](https://github.com/WeslleyHarakawa)
- ❤️ [Pague-me um café](https://buymeacoffee.com/weslleyharakawa)

## Licença

[MIT](../LICENSE) © 2026 Weslley Harakawa

<sub>O ClientSpace é independente e não é afiliado do CloudPanel; esse nome pertence ao respetivo dono.</sub>
