# EPONManager — PHPNuxBill OLT & ONU Plugin

Manage **VSOL EPON OLTs** (`V1601E` and `V1600D` / `EPON-OLT`) directly inside **PHPNuxBill Ultimate** and **Legacy PHPNuxBill** using one shared codebase.

## Features

- **Dashboard:** Network KPIs (`Total`, `Online`, `Offline`, `Open Alerts`), OLT health cards, live OLT detail refresh, manual **Sync Now**, and version/update status.
- **MAC Search:** Instant normalized substring search across ONU MACs and connected router MACs (`aabb`, `aabbcc`, `aa:bb:cc`).
- **ONU Detail & Support Debug Tools:** Live optical metrics (Rx/Tx dBm, voltage, temp, bias, distance, RTT), connected MACs, **Change VLAN** (with live verify + auto-rollback), **Edit Description**, **Reboot ONU**, and **Clear MAC**.
- **OLT & VLAN/ISP Management:** Encrypted OLT credentials (`ext-sodium` with AES-256-CBC fallback), connection test, and per-OLT VLAN/ISP profiles (`tag` / `transparent`).
- **Alerts:** Grouped `pon_outage` (3-minute window), `onu_offline` / `onu_online`, `rx_red` / `rx_recovered`, and `olt_unreachable` with acknowledge controls.
- **Audit & Sync Logs:** Paginated history of every sync run and every write command (before/after JSON, commands sent, raw output, result).
- **Theme- & Update-Safe UI:** Pure native AdminLTE / Bootstrap 3 classes with a tiny scoped stylesheet (`assets/epon.css`).
- **Zero Vendor Bloat:** Uses native PHP `fsockopen()` for Telnet (`EponTelnetTransport`) — no `composer.json` changes or external packages required.

## Requirements

- PHP 8.2+ with `pdo`, `pdo_mysql` (`ext-sodium` recommended)
- MariaDB / MySQL (uses existing PHPNuxBill database with `tbl_epon_*` tables)
- PHPNuxBill Ultimate or Legacy (2025.4+)

## Installation

### PHPNuxBill Ultimate
Copy the `eponmanager/` directory into `system/plugin/`:

```bash
cp -r eponmanager /path/to/ultimate/system/plugin/
```

Tables (`tbl_epon_*`) are created automatically on first load or via `install.php`.

### Legacy PHPNuxBill
Legacy PHPNuxBill only auto-includes `system/plugin/*.php`. Copy the `eponmanager/` folder into `system/plugin/eponmanager/` and add a 2-line loader at `system/plugin/eponmanager.php`:

```php
<?php
require_once __DIR__ . '/eponmanager/eponmanager.php';
```

### Cron Sync (Recommended: every 5 minutes)

```cron
*/5 * * * * php /path/to/phpnuxbill/system/plugin/eponmanager/cron_epon.php >> /var/log/epon_sync.log 2>&1
```

## Roles & Permissions

| Role | Allowed Actions |
|---|---|
| `SuperAdmin`, `Admin` | Full access: OLT CRUD, ISP/VLAN profiles, Sync/Audit Logs, Update Check, plus all Support actions |
| `Support` | Dashboard, MAC Search, ONU Detail (live refresh), Alerts, Change VLAN, Edit Description, Reboot ONU, Clear MAC |
| `Report` | Read-only: Dashboard, MAC Search, ONU Detail, Alerts |

## Versioning & Updates

- Plugin version lives in `EPON_MANAGER_VERSION` (`eponmanager.php`) and `plugin.json` (`version`).
- Database schema version lives in `EPON_DB_VERSION` and is tracked in `tbl_appconfig` (`epon_db_version`).
- Admins see update availability automatically (cached 6 hours) via `plugin.json`'s `update_url` and PHPNuxBill Ultimate Marketplace.

## Safety

- Read/sync operations always pass through `EponReadOnlyTransport` (allow-listed commands only).
- Write operations validate strict integer bounds / ASCII description regex, hold a per-OLT file lock (`epon_with_lock`), verify VLAN changes with automatic rollback on mismatch, and write an immutable row to `tbl_epon_audit_log`.

## License

MIT — see [LICENSE](LICENSE).
