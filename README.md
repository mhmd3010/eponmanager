<div align="center">
  <a href="https://github.com/Safouene1/support-palestine-banner/blob/master/Markdown-pages/Support.md">
    <img src="https://raw.githubusercontent.com/Safouene1/support-palestine-banner/master/StandWithPalestine.svg" alt="StandWithPalestine">
  </a>
</div>

<h1 align="center">EPONManager (<code>eponmanager</code>)</h1>

<p align="center">
  <strong>VSOL EPON OLT &amp; ONU Management Plugin for PHPNuxBill (Ultimate &amp; Legacy)</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP Version">
  <img src="https://img.shields.io/badge/PHPNuxBill-Ultimate%20%7C%20Legacy-3B82F6?style=flat-square" alt="PHPNuxBill">
  <img src="https://img.shields.io/badge/Database-MariaDB%20%7C%20MySQL-4479A1?style=flat-square&logo=mariadb&logoColor=white" alt="Database">
  <img src="https://img.shields.io/badge/OLT-VSOL%20EPON-3b82f6?style=flat-square" alt="VSOL EPON">
  <img src="https://img.shields.io/badge/License-MIT-FF6655?style=flat-square" alt="License">
</p>

---

## Features

- **Home Dashboard:** Network KPI strip (`Total ONUs`, `Online`, `Offline`, `Open Alerts`), OLT health list, last sync time, manual **Sync Now**, and update check badge.
- **MAC Search & ONU Detail:** Fast normalized search by ONU MAC, connected router MAC, or description (`aabb`, `aabbcc`, `aa:bb:cc`), live refresh for optical readings (`Rx`/`Tx` dBm, temp, voltage, bias, distance), and connected MAC list.
- **Support Debug Tools:** **Change VLAN / ISP** (with live verify, auto-rollback on mismatch, and `write` save), **Edit Description** (strict ASCII validation), **Clear MAC**, and **Reboot ONU** — all logged to the audit table.
- **OLT & VLAN/ISP Profiles:** Add/delete OLTs with encrypted Telnet credentials (`ext-sodium` with AES-256-CBC fallback), live connection **Test**, and per-OLT VLAN profiles (`tag` / `transparent`).
- **Alerts Engine:** Automatic `onu_offline` / `onu_online`, `rx_red` / `rx_recovered`, 3-minute grouped `pon_outage`, and `olt_unreachable` alerts with acknowledge support.
- **Theme- & Update-Safe UI:** Built with pure native PHPNuxBill AdminLTE / Bootstrap 3 classes plus a tiny scoped stylesheet (`assets/epon.css`) so it stays safe across themes and future core updates.
- **Safety & Reliability:**
  - Strict read-only command allowlist (`EponReadOnlyTransport`) for sync and live reads.
  - Per-OLT exclusive file locks (`epon_with_lock`) to stop overlapping CLI sessions.
  - >50% ONU count drop safety abort and soft-missing (`missing_since`) handling.
  - Full audit log (`tbl_epon_audit_log`) for every write command.

---

## Tech Stack

- **Backend:** Pure PHP 8.2+ (zero Composer dependencies, native `fsockopen()` Telnet)
- **Database:** Existing PHPNuxBill MariaDB / MySQL (`tbl_epon_*` tables via `ORM::get_db()`)
- **Frontend:** Native PHPNuxBill AdminLTE / Bootstrap 3 Smarty `.tpl` templates
- **Compatibility:** Dual-compatible with **PHPNuxBill Ultimate** and **Legacy PHPNuxBill** (2025.4+)

---

## Requirements

- PHP 8.2+ with `pdo`, `pdo_mysql` (`ext-sodium` recommended)
- MariaDB / MySQL (reuses PHPNuxBill database)
- PHPNuxBill Ultimate or Legacy

---

## Quick Start

### Install via Plugin Manager / Marketplace (Recommended)
Paste `https://github.com/mhmd3010/eponmanager` into **Plugin Manager** (Legacy) or **Marketplace** (Ultimate) — or upload the repo ZIP.

- **Legacy PHPNuxBill:** Automatically copies `plugin/` into `system/plugin/` with uniquely named files (`epon_*.php`, `ui/eponmanager/*.tpl`, `assets/epon.css`) so it never clashes with other plugins like `dataUsage`.
- **PHPNuxBill Ultimate:** Automatically detects `plugin/plugin.json` and installs natively as a Folder plugin (`system/plugin/eponmanager/`).

Tables are created automatically on first load.

### Enable Scheduled Sync (Every 5 Minutes)

```cron
# Legacy flat install:
*/5 * * * * php /path/to/phpnuxbill/system/plugin/includes/epon_cron.php >> /var/log/epon_sync.log 2>&1

# Ultimate folder install:
*/5 * * * * php /path/to/phpnuxbill/system/plugin/eponmanager/includes/epon_cron.php >> /var/log/epon_sync.log 2>&1
```

---

## Roles & Permissions

| Role | Access |
| :--- | :--- |
| `SuperAdmin`, `Admin` | Full access: OLT CRUD, VLAN profiles, Sync & Audit Logs, Update Check, plus all Support actions |
| `Support` | Dashboard, MAC Search, live ONU Detail, Alerts, Change VLAN, Edit Description, Clear MAC, Reboot ONU |
| `Report` | Read-only: Dashboard, MAC Search, ONU Detail, Alerts |

---

## Versioning & Updates

- Plugin version: `EPON_MANAGER_VERSION` (`eponmanager.php`) and `"version"` (`plugin.json`).
- Database schema version: `EPON_DB_VERSION`, tracked in `tbl_appconfig` (`epon_db_version`).
- Admins get automatic update checks (cached 6 hours) through `plugin.json`'s `update_url`.

---

## Development & Testing

- Never connect to a real OLT during development or tests — use `EponFakeTransport` and fixtures.
- Commit only on `dev`; merge to `master` and tag `vX.Y.Z` on releases.
- Syntax check: `find . -name '*.php' -exec php -l {} \;`

---

## Support

Need help or want to support development?

[![Telegram](https://img.shields.io/badge/Telegram-Mahmud-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/mhmd_3010)
[![GitHub](https://img.shields.io/badge/GitHub-mhmd3010-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/mhmd3010)
