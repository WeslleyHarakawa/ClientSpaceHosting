<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="../public/theme/logo-dark.png">
    <img src="../public/theme/logo-light.png" alt="ClientSpace" width="320">
  </picture>
</p>

<h3 align="center">开启您自己的主机业务。让一切自动化。</h3>

<p align="center"><a href="https://clientspace.info">clientspace.info</a></p>

<p align="center">
  <a href="https://clientspace.info/zh/"><b>clientspace.info</b></a> ·
  <a href="#-install">安装</a> ·
  <a href="#-screenshots">截图</a> ·
  <a href="https://buymeacoffee.com/weslleyharakawa">请我喝杯咖啡</a>
</p>

<p align="center">
  <a href="../LICENSE"><img src="https://img.shields.io/badge/license-MIT-2563eb" alt="MIT"></a>
  <img src="https://img.shields.io/badge/Laravel-13-ff2d20" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777bb4" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/CloudPanel-2-0ea5e9" alt="CloudPanel 2">
</p>

<p align="center"><a href="../README.md">English</a> · <a href="README.es.md">Español</a> · <a href="README.pt.md">Português</a> · <a href="README.br.md">Português (Brasil)</a> · <a href="README.fr.md">Français</a> · <a href="README.de.md">Deutsch</a> · <a href="README.it.md">Italiano</a> · <a href="README.nl.md">Nederlands</a> · <a href="README.ru.md">Русский</a> · <b>中文</b></p>

---

ClientSpace Hosting 是部署在您自己服务器上的主机管理与计费面板。包含客户自助区、管理后台、带到期日的套餐、自动创建并启用 SSL 的 PHP 和 WordPress 网站，以及 10 种语言。安装到您的 VPS，通过 Brevo 或任意 SMTP 发信，客户和数据都归您。

ClientSpace Hosting 是运行在 [CloudPanel](https://www.cloudpanel.io) 之上的扩展。CloudPanel 是由其自有团队开发的免费服务器控制面板，是一款独立产品。

> **客户可在线支付账单**：使用 PayPal，Pro 版还支持通过 Stripe 刷卡。新订单立即开通，并按账单收费。

<a id="-features"></a>
## 功能

| | |
|---|---|
| **客户自助办理** | 订购套餐、查看访问信息、修改密码，无需联系您。 |
| **整个业务集中一处** | 客户、套餐、价格、到期日和服务器，一个搜索框全部找到。 |
| **网站自动建好** | 每个订单在 CloudPanel 上创建 PHP 或 WordPress 网站，含数据库和免费 SSL。 |
| **客户欠费？自动处理** | 账单、提醒、最后通知和暂停全部自动进行。客户付款后，网站自动恢复。 |
| **已经有网站？** | 同步功能导入 CloudPanel 上现有的网站，无需从零开始。 |
| **您的品牌，不是我们的** | 自定义新网站首页和暂停页面。 |
| **不让任何网站悄悄占满服务器** | 面板会测量每个网站的文件和数据库，并在服务器占满前提醒您。使用 Pro 时，每个套餐还可设定自己的限额。 |
| **自动更新** | 新版本会先备份数据库，然后自动安装；也可以一键更新。 |
| **每位客户都用自己的语言** | 面板和邮件支持 10 种语言，按访客的国家或浏览器选择。深色和浅色主题。 |

<a id="-pro"></a>
Community vs Pro: [clientspace.info](https://clientspace.info/zh/#editions) · [Pro](https://clientspace.info/pro)

## 磁盘空间

CloudPanel 不限制单个网站的磁盘用量：一个网站就能占满整台服务器，使其他网站全部停止。ClientSpace 每三小时测量每个网站的文件和数据库，并及时提醒您。

- 在 **Hosting Plans** 中填写 **Disk space (GB)**。该限额适用于客户在此套餐中的所有网站合计。留空表示不限，您已有的套餐保持不限。
- **Subscriptions** 显示每个网站的用量，**Servers** 显示每台服务器的占用情况。客户可在客户区查看自己的用量。
- 达到 80% 和 100% 时，客户会收到邮件。套餐用满后，客户不能再添加网站。
- 当服务器磁盘达到 80% 和 95% 时，您会收到邮件。

它只测量和提醒：不会删除任何内容，超出限额的网站仍然在线，并且在您处理之前可能继续增长。按套餐限额和对客户的提醒需要 Pro。没有 Pro 或 Pro 到期后，所有套餐均不限量；已保存的限额会随 Pro 恢复。测量网站和服务器将满提醒是免费的。

<a id="-screenshots"></a>
## 截图

<table>
<tr><td width="50%" align="center"><a href="screenshots/admin-dashboard.png"><img src="screenshots/admin-dashboard.png" alt="管理概览"></a><br><sub>管理概览</sub></td><td width="50%" align="center"><a href="screenshots/admin-subscriptions.png"><img src="screenshots/admin-subscriptions.png" alt="订阅"></a><br><sub>订阅</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-clients.png"><img src="screenshots/admin-clients.png" alt="客户"></a><br><sub>客户</sub></td><td width="50%" align="center"><a href="screenshots/admin-new-host.png"><img src="screenshots/admin-new-host.png" alt="新建主机"></a><br><sub>新建主机</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-plans.png"><img src="screenshots/admin-plans.png" alt="套餐"></a><br><sub>套餐</sub></td><td width="50%" align="center"><a href="screenshots/home.png"><img src="screenshots/home.png" alt="首页"></a><br><sub>首页</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/client-dashboard.png"><img src="screenshots/client-dashboard.png" alt="客户中心"></a><br><sub>客户中心</sub></td><td width="50%" align="center"><a href="screenshots/client-site.png"><img src="screenshots/client-site.png" alt="网站详情"></a><br><sub>网站详情</sub></td></tr>
</table>

## 工作原理

```
您的客户  ──▶  hosting.yourdomain.com   ClientSpace   套餐 · 订阅
                        │
                        ▼
                 cp.yourdomain.com        CloudPanel    网站 · 数据库 · SSL
```

ClientSpace 与 CloudPanel 运行在同一台服务器上，通过一个命令受限且经过校验的小工具来创建网站。

## 系统要求

| | |
|---|---|
| **服务器** | 具有 root 权限的全新 VPS |
| **系统** | Ubuntu 22.04 / 24.04 / 26.04 或 Debian 12 / 13 |
| **配置** | 至少 2 GB 内存和 10 GB 磁盘 |
| **DNS** | 两条 A 记录：cp. 和 hosting. |

<a id="-install"></a>
## 安装

### 1. 将两个子域名指向 VPS

用服务器 IP 创建以下 A 记录：

```
cp.yourdomain.com        A     xxx.x.xxx.xx
hosting.yourdomain.com   A     xxx.x.xxx.xx
*.yourdomain.com         A     xxx.x.xxx.xx
```

<b>为客户提供子域名</b>（client.yourdomain.com）：再添加一条名称为 <b>*</b>、指向同一 IP 的 <b>A</b> 记录，并在安装时填写你的域名。否则客户只能使用自己的域名。

### 2. 运行一条命令

```bash
curl -fsSL https://clientspace.info/install | sudo bash
```

以 root 身份通过 SSH 登录。安装程序会询问两个域名和您的邮箱，然后安装 CloudPanel 和 ClientSpace。

或直接从 GitHub 安装：

```bash
curl -fsSL https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main/install.sh | sudo bash
```

> 请只在全新服务器上使用：安装程序会部署完整的主机环境。

### 3. 登录

密码只在安装结束时显示一次。首次登录后请修改。

### 4. 配置您的业务

在 ClientSpace 中检查套餐和价格，配置邮件（SMTP）并添加客户。新注册用户可自行订购。

### 5. 保持更新

在面板中打开 设置 > 更新：开启自动更新，或点击“立即更新”。更新前会先备份数据库。也可在服务器上以 root 运行：

```bash
curl -fsSL https://clientspace.info/update | sudo bash
```

## FAQ

<details><summary><b>需要事先安装 CloudPanel 吗？</b></summary>

不需要。安装程序已包含；若已安装则直接使用。

</details>
<details><summary><b>免费吗？</b></summary>

是的。Community 版免费，采用 MIT 许可证。Pro 是可选订阅，增加多台服务器、Stripe、按套餐限制磁盘空间、服务目录和白标。

</details>
<details><summary><b>能向客户收款吗？</b></summary>

可以。客户用 PayPal 支付账单，Pro 版还可通过 Stripe 刷卡。

</details>
<details><summary><b>系统是什么语言？</b></summary>

面板提供 10 种语言：English, Español, Português, Português (Brasil), Français, Deutsch, Italiano, Nederlands, Русский, 中文。默认按访客的国家或浏览器选择，可在任意页面切换。

</details>
<details><summary><b>它属于 CloudPanel 吗？</b></summary>

不是。这是一个独立项目。

</details>

## 问题与帮助

给我们发邮件，或在 GitHub 上提交 issue。

- ✉️ [hello@clientspace.info](mailto:hello@clientspace.info)
- [X / Twitter](https://x.com/weslleyharakawa) · [LinkedIn](https://www.linkedin.com/in/weslleyharakawa) · [GitHub](https://github.com/WeslleyHarakawa)
- ❤️ [请我喝杯咖啡](https://buymeacoffee.com/weslleyharakawa)

## 许可证

[MIT](../LICENSE) © 2026 Weslley Harakawa

<sub>ClientSpace 是独立项目，与 CloudPanel 无关联；相关名称归各自所有者所有。</sub>
