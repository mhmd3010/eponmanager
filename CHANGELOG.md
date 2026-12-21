# Changelog

All notable changes to **EPONManager** are documented in this file.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-21

### Added
- Dual-compatible plugin architecture for both **PHPNuxBill Ultimate** (folder plugin with `plugin.json`) and **Legacy PHPNuxBill** (idempotency guard, `register_route()` fallback to `register_menu()`, dynamic `EPON_PLUGIN_DIR`).
- Zero-dependency **Telnet transport** (`fsockopen()`) with Telnet IAC negotiation, prompt detection, and async OLT log line stripping.
- Strict **`EponReadOnlyTransport`** command allowlist separating read/sync paths from write actions.
- **VSOL EPON driver** supporting both `V1601E` and `V1600D` / `EPON-OLT` firmware families (`EponVsolDriver` + `EponVsolParser`).
- **`EponSyncWorker`** with per-OLT file locking (`epon_with_lock`), >50% ONU drop safety abort, soft-missing (`missing_since`), metrics throttling, and offline optical/distance preservation.
- **`EponAlertsEngine`** detecting `onu_offline`, `onu_online`, `rx_red`, `rx_recovered`, `pon_outage` (3-minute cluster grouping), and `olt_unreachable`.
- **`EponOnuActions`** providing atomic **Change VLAN** (live pre-read, post-write verify, auto-rollback on mismatch, `write` persistence), **Edit Description**, **Reboot ONU**, and **Clear MAC** — all audited in `tbl_epon_audit_log`.
- **RBAC**: `SuperAdmin`/`Admin` (full access), `Support` (dashboard, search, live ONU detail, alerts, VLAN/description/reboot/clear-MAC debugging), `Report` (read-only).
- Pure native PHPNuxBill AdminLTE / Bootstrap 3 Smarty UI templates with minimal theme-safe scoped CSS (`assets/epon.css`).
- Built-in versioning (`EPON_MANAGER_VERSION`, `EPON_DB_VERSION`, `plugin.json`) and cached remote update check (`epon_check_update()`).
- CLI cron sync worker (`cron_epon.php`), `install.php`, and `uninstall.php`.
