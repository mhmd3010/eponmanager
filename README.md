<div align="center">
  <a href="https://github.com/Safouene1/support-palestine-banner/blob/master/Markdown-pages/Support.md">
    <img src="https://raw.githubusercontent.com/Safouene1/support-palestine-banner/master/StandWithPalestine.svg" alt="StandWithPalestine">
  </a>
</div>

<h1 align="center">EPONManager (<code>eponmanager</code>)</h1>

<p align="center">
  <strong>EPON OLT &amp; ONU Management Plugin for PHPNuxBill (Ultimate &amp; Legacy)</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP Version">
  <img src="https://img.shields.io/badge/PHPNuxBill-Ultimate%20%7C%20Legacy-3B82F6?style=flat-square" alt="PHPNuxBill">
  <img src="https://img.shields.io/badge/Database-MariaDB%20%7C%20MySQL-4479A1?style=flat-square&logo=mariadb&logoColor=white" alt="Database">
  <img src="https://img.shields.io/badge/License-MIT-FF6655?style=flat-square" alt="License">
</p>

---

Manage your EPON OLTs and ONUs right inside PHPNuxBill. Search customers by MAC, check live optical power, change VLANs safely, reboot ONUs, and get alerted when links go down — no extra packages or external servers needed.

---

## What It Does

- **Dashboard:** See total, online, and offline ONUs, OLT health, open alerts, and run a manual **Sync Now** anytime.
- **Fast ONU Search & Live View:** Find ONUs by ONU MAC, connected router MAC, or description (`aabb`, `aa:bb:cc`, etc.). Open any ONU to refresh live Rx/Tx power, temperature, voltage, bias, distance, and learned MACs.
- **Quick Support Actions:** Change VLAN / ISP profile (checks the OLT after saving and rolls back if it doesn't match), edit descriptions, clear learned MACs, and reboot ONUs — every change is logged.
- **OLT & VLAN Profiles:** Add OLTs with encrypted Telnet passwords, test connections live, and set up reusable VLAN profiles (`tag` / `transparent`).
- **Alerts:** Flags offline ONUs, weak Rx signal, grouped PON outages (3-minute window), and unreachable OLTs, with acknowledge support.
- **Safe Syncing:** Read-only command allowlist for all sync/live reads, non-blocking per-OLT lock so overlapping syncs skip cleanly, and automatic abort if ONU count suddenly drops over 50%.
- **Theme-Friendly UI:** Uses PHPNuxBill's own AdminLTE / Bootstrap 3 components so it blends into your theme and survives core updates.

---

## Requirements

- PHP 8.2+ with `pdo` and `pdo_mysql` (`ext-sodium` recommended for encryption)
- MariaDB / MySQL (uses your existing PHPNuxBill database)
- PHPNuxBill **Ultimate** or **Legacy** (2025.4+)
- EPON OLTs over Telnet (tested with VSOL V1601E / V1600D style CLI)

---

## Installation

Paste `https://github.com/mhmd3010/eponmanager` into **Plugin Manager** (Legacy) or **Marketplace** (Ultimate) — or upload the repo ZIP.

- **Legacy:** Copies `plugin/` into `system/plugin/` with prefixed filenames so it won't clash with other plugins.
- **Ultimate:** Installs cleanly as a folder plugin under `system/plugin/eponmanager/`.

Database tables are created automatically the first time you open the plugin.

### Scheduled Sync (every 5 minutes)

You can copy the exact cron command for your install from **EPON Manager → Settings**. Example:

```cron
# Legacy install:
*/5 * * * * php /path/to/phpnuxbill/system/plugin/includes/epon_cron.php >> /var/log/epon_sync.log 2>&1

# Ultimate install:
*/5 * * * * php /path/to/phpnuxbill/system/plugin/eponmanager/includes/epon_cron.php >> /var/log/epon_sync.log 2>&1
```

---

## Roles

| Role | Access |
| :--- | :--- |
| `SuperAdmin`, `Admin` | Everything: OLTs, VLAN profiles, Settings, Logs, plus all support actions |
| `Support` | Dashboard, ONU search, live detail, Alerts, VLAN change, description edit, clear MAC, reboot |
| `Report` | Read-only view of Dashboard, ONUs, and Alerts |

---

## Updates & Notes

- Admins can check for new releases from **Settings** (version is tracked in `eponmanager.php` and `plugin.json`).
- No Composer dependencies — Telnet runs over native PHP `fsockopen()`.
- Development commits live on `dev`; releases are tagged and merged to `master`.

---

## Support

[![Telegram](https://img.shields.io/badge/Telegram-Mahmud-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/mhmd_3010)
[![GitHub](https://img.shields.io/badge/GitHub-mhmd3010-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/mhmd3010)
