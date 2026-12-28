<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="../public/theme/logo-dark.png">
    <img src="../public/theme/logo-light.png" alt="ClientSpace" width="320">
  </picture>
</p>

<h3 align="center">Lanza tu propio negocio de hosting. Automatízalo todo.</h3>

<p align="center"><a href="https://clientspace.info">clientspace.info</a></p>

<p align="center">
  <a href="https://clientspace.info/es/"><b>clientspace.info</b></a> ·
  <a href="#-install">Instalar</a> ·
  <a href="#-screenshots">Capturas</a> ·
  <a href="https://buymeacoffee.com/weslleyharakawa">Invítame a un café</a>
</p>

<p align="center">
  <a href="../LICENSE"><img src="https://img.shields.io/badge/license-MIT-2563eb" alt="MIT"></a>
  <img src="https://img.shields.io/badge/Laravel-13-ff2d20" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777bb4" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/CloudPanel-2-0ea5e9" alt="CloudPanel 2">
</p>

<p align="center"><a href="../README.md">English</a> · <b>Español</b> · <a href="README.pt.md">Português</a> · <a href="README.br.md">Português (Brasil)</a> · <a href="README.fr.md">Français</a> · <a href="README.de.md">Deutsch</a> · <a href="README.it.md">Italiano</a> · <a href="README.nl.md">Nederlands</a> · <a href="README.ru.md">Русский</a> · <a href="README.zh.md">中文</a></p>

---

ClientSpace Hosting es un panel autoalojado de gestión y facturación de hosting. Tienes área de cliente, panel de administración, planes con vencimiento, sitios PHP y WordPress automáticos con SSL y 10 idiomas. Instálalo en tu propio VPS, envía correo por Brevo o cualquier SMTP y conserva tus clientes y datos.

ClientSpace Hosting es un complemento que funciona sobre [CloudPanel](https://www.cloudpanel.io). CloudPanel es un panel de control de servidores gratuito, hecho por su propio equipo; es un producto aparte.

> **Tus clientes pagan las facturas en línea** con PayPal, y con tarjeta mediante Stripe en la edición Pro. Un pedido nuevo empieza al momento y se cobra por factura.

<a id="-features"></a>
## Qué incluye

| | |
|---|---|
| **Tus clientes se atienden solos** | Piden un plan, ven sus accesos y cambian contraseñas sin escribirte. |
| **Todo tu negocio en un lugar** | Clientes, planes, precios, vencimientos y servidores, con una sola búsqueda. |
| **Sitios que se crean solos** | Cada pedido crea el sitio PHP o WordPress en CloudPanel, con base de datos y SSL gratis. |
| **¿Alguien no paga? Va solo** | Factura, recordatorios, último aviso y suspensión salen solos. Cuando el cliente paga, el sitio vuelve. |
| **¿Ya tienes sitios?** | La sincronización trae lo que está en tu CloudPanel: no empiezas de cero. |
| **Tu marca, no la nuestra** | Edita la página de inicio de los sitios nuevos y la de suspensión. |
| **Ningún sitio llena tu servidor por sorpresa** | El panel mide los archivos y bases de datos de cada sitio y te avisa antes de que el servidor se llene. Con Pro, cada plan tiene además su límite. |
| **Se actualiza solo** | Las versiones nuevas se instalan solas, con copia previa de la base de datos, o con un clic si lo prefieres. |
| **Cada cliente en su idioma** | 10 idiomas en el panel y en los correos, según el país o el navegador del visitante. Tema oscuro y claro. |

<a id="-pro"></a>
Community vs Pro: [clientspace.info](https://clientspace.info/es/#editions) · [Pro](https://clientspace.info/pro)

## Espacio en disco

CloudPanel no limita el disco de cada sitio: uno solo puede llenar todo el servidor y detener los demás. ClientSpace mide los archivos y las bases de datos de cada sitio cada tres horas y te avisa a tiempo.

- En **Hosting Plans**, rellena **Disk space (GB)**. El límite vale para todos los sitios de un cliente en ese plan juntos. Vacío significa ilimitado, y así se quedan los planes que ya tenías.
- **Subscriptions** muestra cuánto ocupa cada sitio, y **Servers** lo lleno que está cada servidor. El cliente ve su uso en el área de cliente.
- El cliente recibe un correo al 80% y al 100%. Con el plan lleno no puede añadir otro sitio.
- Tú recibes un correo cuando el disco de un servidor llega al 80% y al 95%.

Mide y avisa: no se borra nada, y un sitio que supera su límite sigue en línea y puede seguir creciendo hasta que actúes. El límite por plan y los avisos al cliente requieren Pro. Sin Pro, o cuando termina, todos los planes son ilimitados; los límites guardados vuelven con Pro. Medir los sitios y el aviso de servidor lleno son gratis.

<a id="-screenshots"></a>
## Capturas

<table>
<tr><td width="50%" align="center"><a href="screenshots/admin-dashboard.png"><img src="screenshots/admin-dashboard.png" alt="Panel de administración"></a><br><sub>Panel de administración</sub></td><td width="50%" align="center"><a href="screenshots/admin-subscriptions.png"><img src="screenshots/admin-subscriptions.png" alt="Suscripciones"></a><br><sub>Suscripciones</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-clients.png"><img src="screenshots/admin-clients.png" alt="Clientes"></a><br><sub>Clientes</sub></td><td width="50%" align="center"><a href="screenshots/admin-new-host.png"><img src="screenshots/admin-new-host.png" alt="Nuevo host"></a><br><sub>Nuevo host</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/admin-plans.png"><img src="screenshots/admin-plans.png" alt="Planes"></a><br><sub>Planes</sub></td><td width="50%" align="center"><a href="screenshots/home.png"><img src="screenshots/home.png" alt="Página de inicio"></a><br><sub>Página de inicio</sub></td></tr>
<tr><td width="50%" align="center"><a href="screenshots/client-dashboard.png"><img src="screenshots/client-dashboard.png" alt="Área de cliente"></a><br><sub>Área de cliente</sub></td><td width="50%" align="center"><a href="screenshots/client-site.png"><img src="screenshots/client-site.png" alt="Datos del sitio"></a><br><sub>Datos del sitio</sub></td></tr>
</table>

## Cómo funciona

```
Tu cliente  ──▶  hosting.tudominio.com   ClientSpace   planes · suscripciones
                        │
                        ▼
                 cp.tudominio.com        CloudPanel    sitios · bases de datos · SSL
```

ClientSpace se ejecuta en el mismo servidor que CloudPanel y le pide crear los sitios mediante un pequeño asistente con comandos limitados y validados.

## Requisitos

| | |
|---|---|
| **Servidor** | Un VPS limpio con acceso root |
| **Sistema** | Ubuntu 22.04 / 24.04 / 26.04 o Debian 12 / 13 |
| **Tamaño** | 2 GB de RAM y 10 GB de disco o más |
| **DNS** | Dos registros A: cp. y hosting. |

<a id="-install"></a>
## Instalación

### 1. Apunta dos subdominios a tu VPS

Crea estos registros A con la IP de tu servidor:

```
cp.tudominio.com        A     xxx.x.xxx.xx
hosting.tudominio.com   A     xxx.x.xxx.xx
*.tudominio.com         A     xxx.x.xxx.xx
```

<b>Subdominios para tus clientes</b> (cliente.tudominio.com): crea también un registro <b>A</b> con el nombre <b>*</b> hacia la misma IP e indica tu dominio al instalador. Sin eso, los clientes solo pueden usar su propio dominio.

### 2. Ejecuta un comando

```bash
curl -fsSL https://clientspace.info/install | sudo bash
```

Conéctate por SSH como root. El instalador pide los dos dominios y tu correo, e instala CloudPanel y ClientSpace.

O directamente desde GitHub:

```bash
curl -fsSL https://raw.githubusercontent.com/WeslleyHarakawa/ClientSpaceHosting/main/install.sh | sudo bash
```

> Usa solo un servidor nuevo: el instalador monta una pila de hosting completa.

### 3. Inicia sesión

La contraseña se muestra una vez al final. Cámbiala después del primer acceso.

### 4. Configura tu negocio

En ClientSpace, revisa planes y precios, configura el correo (SMTP) y añade tus clientes. Quien se registre puede contratar hosting por sí mismo.

### 5. Mantenlo actualizado

En tu panel, abre Ajustes > Actualizaciones: activa las actualizaciones automáticas o pulsa Actualizar ahora. Antes se copia la base de datos. Lo mismo, como root en el servidor:

```bash
curl -fsSL https://clientspace.info/update | sudo bash
```

## FAQ

<details><summary><b>¿Necesito CloudPanel antes?</b></summary>

No. El instalador lo incluye. Si ya está, se reutiliza.

</details>
<details><summary><b>¿Es gratis?</b></summary>

Sí. La edición Community es gratis y tiene licencia MIT. Pro es una suscripción opcional que añade varios servidores, Stripe, límite de espacio en disco por plan, catálogo de servicios y marca propia.

</details>
<details><summary><b>¿Cobra a mis clientes?</b></summary>

Sí. Los clientes pagan sus facturas con PayPal, o con tarjeta mediante Stripe en la edición Pro.

</details>
<details><summary><b>¿En qué idioma está la aplicación?</b></summary>

El panel está en 10 idiomas: English, Español, Português, Português (Brasil), Français, Deutsch, Italiano, Nederlands, Русский, 中文. Usa el del país o del navegador del visitante y se puede cambiar en cualquier pantalla.

</details>
<details><summary><b>¿Es parte de CloudPanel?</b></summary>

No. Es un proyecto independiente.

</details>

## Dudas o ayuda

Escríbenos o abre una issue en GitHub.

- ✉️ [hello@clientspace.info](mailto:hello@clientspace.info)
- [X / Twitter](https://x.com/weslleyharakawa) · [LinkedIn](https://www.linkedin.com/in/weslleyharakawa) · [GitHub](https://github.com/WeslleyHarakawa)
- ❤️ [Invítame a un café](https://buymeacoffee.com/weslleyharakawa)

## Licencia

[MIT](../LICENSE) © 2026 Weslley Harakawa

<sub>ClientSpace es independiente y no está afiliado a CloudPanel; ese nombre pertenece a su dueño.</sub>
