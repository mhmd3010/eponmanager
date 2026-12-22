<div align="center">
  <a href="https://github.com/Safouene1/support-palestine-banner/blob/master/Markdown-pages/Support.md">
    <img src="https://raw.githubusercontent.com/Safouene1/support-palestine-banner/master/StandWithPalestine.svg" alt="StandWithPalestine">
  </a>
</div>

<h1 align="center">EPONManager</h1>

<p align="center">EPON OLT &amp; ONU management plugin for PHPNuxBill Legacy.</p>

---

## Features

- **Dashboard:** ONU totals, OLT status, critical alerts, and **Info** modal with per-PON counts.
- **Instant Search:** Search button on every page for ONU MAC, router MAC, or description.
- **ONU Detail:** Live optical signal, VLAN, connected devices (MAC + VLAN), edit description, change VLAN (with typed confirmation), clear MAC, and reboot ONU.
- **Ports:** Live inline-SVG faceplate for PON and uplink/SFP ports with detail modal and refresh.
- **VLANs:** Pull VLANs directly from the OLT (`show vlan`).
- **Alerts & Telegram:** Transition-based offline/online alerts for OLTs and ports with Telegram notifications via PHPNuxBill.

## Install

Paste `https://github.com/mhmd3010/eponmanager` into **Plugin Manager** (or upload the ZIP).

Manual install:

```bash
cp -r plugin/* /path/to/phpnuxbill/system/plugin/
```

Tables are created automatically when you open the plugin.

## Cron (every 5 minutes)

Copy the command from **EPON Manager → Settings**:

```cron
*/5 * * * * php /path/to/phpnuxbill/system/plugin/eponmanager.php --cron >> /var/log/epon_sync.log 2>&1
```

## Support

- [Telegram](https://t.me/mhmd_3010)
- [GitHub](https://github.com/mhmd3010/eponmanager)
