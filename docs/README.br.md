<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="../public/theme/logo-dark.png">
    <img src="../public/theme/logo-light.png" alt="ClientSpace" width="320">
  </picture>
</p>

<h3 align="center">Lance seu próprio negócio de hospedagem. Automatize tudo.</h3>

<p align="center"><a href="https://clientspace.info">clientspace.info</a></p>

<p align="center">
  <a href="https://clientspace.info/br/"><b>clientspace.info</b></a> ·
  <a href="#-install">Instalar</a> ·
  <a href="#-screenshots">Telas</a> ·
  <a href="https://buymeacoffee.com/weslleyharakawa">Me pague um café</a>
</p>

<p align="center">
  <a href="../LICENSE"><img src="https://img.shields.io/badge/license-MIT-2563eb" alt="MIT"></a>
  <img src="https://img.shields.io/badge/Laravel-13-ff2d20" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777bb4" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/CloudPanel-2-0ea5e9" alt="CloudPanel 2">
</p>

<p align="center"><a href="../README.md">English</a> · <a href="README.es.md">Español</a> · <a href="README.pt.md">Português</a> · <b>Português (Brasil)</b> · <a href="README.fr.md">Français</a> · <a href="README.de.md">Deutsch</a> · <a href="README.it.md">Italiano</a> · <a href="README.nl.md">Nederlands</a> · <a href="README.ru.md">Русский</a> · <a href="README.zh.md">中文</a></p>

---

O ClientSpace Hosting é um painel instalado no seu servidor para gerenciar e faturar hospedagem. Você recebe área do cliente, painel administrativo, planos com vencimento, sites PHP e WordPress automáticos com SSL e 10 idiomas. Instale no seu VPS, envie e-mail pelo Brevo ou qualquer SMTP e fique com seus clientes e dados.

O ClientSpace Hosting é um complemento que funciona em cima do [CloudPanel](https://www.cloudpanel.io). O CloudPanel é um painel de controle de servidores gratuito, feito pela própria equipe dele; é um produto separado.

> **Seus clientes pagam as faturas online** com PayPal, e com cartão pelo Stripe na edição Pro. Um pedido novo começa na hora e é cobrado por fatura.

<a id="-features"></a>
## O que vem junto

| | |
|---|---|
| **Seu cliente se vira sozinho** | Ele contrata o plano, vê os acessos e troca senhas sem precisar te chamar. |
| **Seu negócio inteiro num lugar** | Clientes, planos, preços, vencimentos e servidores, com uma busca só. |
| **Site criado sem você mexer** | Cada pedido cria o site PHP ou WordPress no CloudPanel, com banco de dados e SSL grátis. |
| **Cliente não pagou? Roda sozinho** | Fatura, lembretes, último aviso e suspensão saem sozinhos. Quando o cliente paga, o site volta. |
| **Já tem sites no ar?** | A sincronização traz o que está no seu CloudPanel: você não começa do zero. |
| **A sua marca, não a nossa** | Edite a página inicial dos sites novos e a de suspensão. |
| **Nenhum site enche o servidor sem avisar** | O painel mede os arquivos e bancos de dados de cada site e avisa você antes de o servidor encher. Com o Pro, cada plano também tem o seu limite. |
| **Atualiza sozinho** | As versões novas se instalam sozinhas, com cópia prévia do banco de dados, ou com um clique se você preferir. |
| **Cada cliente no seu idioma** | 10 idiomas no painel e nos e-mails, conforme o país ou o navegador do visitante. Tema escuro e claro. |

<a id="-pro"></a>
Community vs Pro: [clientspace.info](https://clientspace.info/br/#editions) · [Pro](https://clientspace.info/pro)

## Espaço em disco

O CloudPanel não limita o disco de cada site: um só site pode encher o servidor inteiro e parar todos os outros. O ClientSpace mede os arquivos e os bancos de dados de cada site a cada três horas e avisa a tempo.

- Em **Hosting Plans**, preencha **Disk space (GB)**. O limite vale para todos os sites de um cliente nesse plano juntos. Vazio significa ilimitado, e é assim que ficam os planos que você já tinha.
- **Subscriptions** mostra quanto cada site ocupa, e **Servers** mostra a ocupação de cada servidor. O cliente vê o próprio uso na área do cliente.
- O cliente recebe um e-mail em 80% e em 100%. Com o plano cheio, não pode adicionar outro site.
- Você recebe um e-mail quando o disco de um servidor chega a 80% e a 95%.

Mede e avisa: nada é apagado, e um site acima do limite continua no ar e pode continuar crescendo até você agir. O limite por plano e os avisos ao cliente precisam do Pro. Sem o Pro, ou quando ele termina, todos os planos ficam ilimitados; os limites salvos voltam com o Pro. Medir os sites e o aviso de servidor cheio são grátis.

<a id="-screenshots"></a>
## Telas

<table>
<tr><td width="50%" align="center"><a href="screenshots/admin-dashboard.png"><img src="screenshots/admin-dashboard.png" alt="Painel administrativo"></a><br><sub>Painel administrativo</sub></td><td width="50%" align="center"><a href="screenshots/admin-subscriptions.png"><img src="screenshots/admin-subscriptions.png" alt="Assinaturas"></a><br><sub>Assinaturas</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-clients.png"><img src="screenshots/admin-clients.png" alt="Clientes"></a><br><sub>Clientes</sub></td><td width="50%" align="center"><a href="screenshots/admin-new-host.png"><img src="screenshots/admin-new-host.png" alt="Nova hospedagem"></a><br><sub>Nova hospedagem</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-plans.png"><img src="screenshots/admin-plans.png" alt="Planos"></a><br><sub>Planos</sub></td><td width="50%" align="center"><a href="screenshots/home.png"><img src="screenshots/home.png" alt="Página inicial"></a><br><sub>Página inicial</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/client-dashboard.png"><img src="screenshots/client-dashboard.png" alt="Área do cliente"></a><br><sub>Área do cliente</sub></td><td width="50%" align="center"><a href="screenshots/client-site.png"><img src="screenshots/client-site.png" alt="Dados do site"></a><br><sub>Dados do site</sub></td></tr>
</table>

## Como funciona

```
Seu cliente  ──▶  hosting.seudominio.com   ClientSpace   planos · assinaturas
                        │
                        ▼
                 cp.seudominio.com        CloudPanel    sites · bancos de dados · SSL
```

O ClientSpace roda no mesmo servidor do CloudPanel e pede a criação dos sites por meio de um pequeno auxiliar com comandos limitados e validados.

## Requisitos

| | |
|---|---|
| **Servidor** | Um VPS limpo com acesso root |
| **Sistema** | Ubuntu 22.04 / 24.04 / 26.04 ou Debian 12 / 13 |
| **Tamanho** | 2 GB de RAM e 10 GB de disco ou mais |
| **DNS** | Dois registros A: cp. e hosting. |

<a id="-install"></a>
## Instalação

### 1. Aponte dois subdomínios para o seu VPS

Crie estes registros A com o IP do seu servidor:

```
cp.seudominio.com        A     xxx.x.xxx.xx
hosting.seudominio.com   A     xxx.x.xxx.xx
*.seudominio.com         A     xxx.x.xxx.xx
```

<b>Subdomínios para os seus clientes</b> (cliente.seudominio.com): crie também um registro <b>A</b> com o nome <b>*</b> para o mesmo IP e informe o seu domínio ao instalador. Sem isso, os clientes só podem usar o próprio domínio.

### 2. Rode um comando

```bash
curl -fsSL https://clientspace.info/install | sudo bash
```

Conecte por SSH como root. O instalador pede os dois domínios e o seu e-mail, e instala o CloudPanel e o ClientSpace.

Ou direto do GitHub:

```bash
curl -fsSL https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main/install.sh | sudo bash
```

> Use apenas um servidor novo: o instalador monta uma pilha de hospedagem completa.

### 3. Entre no painel

A senha aparece uma única vez no final. Troque depois do primeiro acesso.

### 4. Configure o seu negócio

No ClientSpace, revise planos e preços, configure o e-mail (SMTP) e cadastre seus clientes. Quem se cadastrar pode contratar hospedagem sozinho.

### 5. Mantenha atualizado

No seu painel, abra Configurações > Atualizações: ligue as atualizações automáticas ou clique em Atualizar agora. Antes é feita uma cópia do banco de dados. O mesmo, como root no servidor:

```bash
curl -fsSL https://clientspace.info/update | sudo bash
```

## FAQ

<details><summary><b>Preciso ter o CloudPanel antes?</b></summary>

Não. O instalador já inclui. Se ele já existir, é reaproveitado.

</details>
<details><summary><b>É gratuito?</b></summary>

Sim. A edição Community é grátis e tem licença MIT. O Pro é uma assinatura opcional que adiciona vários servidores, Stripe, limite de espaço em disco por plano, catálogo de serviços e marca própria.

</details>
<details><summary><b>Ele cobra dos meus clientes?</b></summary>

Sim. Os clientes pagam as faturas com PayPal, ou com cartão pelo Stripe na edição Pro.

</details>
<details><summary><b>Em que idioma é o sistema?</b></summary>

O painel vem em 10 idiomas: English, Español, Português, Português (Brasil), Français, Deutsch, Italiano, Nederlands, Русский, 中文. Segue o país ou o navegador do visitante e pode ser trocado em qualquer tela.

</details>
<details><summary><b>Faz parte do CloudPanel?</b></summary>

Não. É um projeto independente.

</details>

## Dúvidas ou ajuda

Escreva para nós ou abra uma issue no GitHub.

- ✉️ [hello@clientspace.info](mailto:hello@clientspace.info)
- [X / Twitter](https://x.com/weslleyharakawa) · [LinkedIn](https://www.linkedin.com/in/weslleyharakawa) · [GitHub](https://github.com/WeslleyHarakawa)
- ❤️ [Me pague um café](https://buymeacoffee.com/weslleyharakawa)

## Licença

[MIT](../LICENSE) © 2026 Weslley Harakawa

<sub>O ClientSpace é independente e não é afiliado ao CloudPanel; esse nome pertence ao seu dono.</sub>
