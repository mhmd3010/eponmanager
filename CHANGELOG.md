# Changelog

Simple notes on what changed in each version of **EPONManager**.

## [1.0.1] - 2026-12-21

### Fixed
- Removed duplicate "EPON Manager" sidebar entry on PHPNuxBill Ultimate (now registered from `plugin.json` on Ultimate and via `register_menu()` on Legacy only).
- Fixed crash when opening EPON Manager because `Admin::_info()` returns an `ORM` object instead of a plain array.
- Made the mobile navigation bar a clean single-row scrollable strip with a tidy version/update row underneath instead of wrapping into 3 rows.
- Updated CSS cache-busting to use `filemtime()` so style changes load immediately.

### Changed
- Added short core-style info boxes (`bs-callout bs-callout-info`) at the bottom of the OLTs, VLANs, and ONUs pages to match `Network → Routers`.

## [1.0.0] - 2026-12-21

### Added
- First working release for both PHPNuxBill Ultimate and Legacy (same codebase).
- Connects to VSOL EPON OLTs (`V1601E` and `V1600D` / `EPON-OLT`) over Telnet using native PHP `fsockopen()` — no extra packages needed.
- Syncs OLTs safely in read-only mode with file locking, stops if the ONU count suddenly drops over 50%, and keeps missing ONUs instead of deleting them.
- Dashboard with online/offline counts, OLT list, manual Sync Now button, and open alert count.
- Fast ONU search by MAC, connected device MAC, or description.
- ONU detail page with live refresh, optical readings (Rx/Tx, temp, voltage, bias), connected MACs, and recent action history.
- Support actions right from the ONU page: change VLAN (checks after saving and rolls back automatically if it doesn't match), edit description, clear MAC, and reboot ONU. Everything gets logged.
- Alerts for offline ONUs, weak Rx signal, PON outages grouped within 3 minutes, and unreachable OLTs.
- Encrypted OLT passwords and role checks (`SuperAdmin`/`Admin` full access, `Support` can debug customers, `Report` is view-only).
- Clean AdminLTE / Bootstrap 3 screens so it blends with PHPNuxBill themes and stays safe on core updates.
- Built-in version tracking and update check for admins, plus `cron_epon.php` for scheduled syncs.

### Changed
- Matched `README.md` layout and badges to `oltman`.
- Added PHPNuxBill and Mahmud author headers (with `Bismillahir Rahmanir Rahim`) to all PHP files.
- Updated `AGENTS.md` with dev-only commit, tagging, versioning, and simple changelog rules.
