# Changelog

Simple notes on what changed in each version of **Simple OLT**.

## [2.0.4] - 2026-12-26

### Security
- Wrapped ONU action error toasts (`change_vlan`, `update_description`, `reboot_onu`, `clear_mac`) in `simpleolt_toast_text()` to prevent JS toast string breakage in Legacy's `header.tpl`.
- Added Encrypt-then-MAC (`aes2:` + `HMAC-SHA256` verified with `hash_equals()`) to the `aes-256-cbc` fallback when `ext-sodium` is unavailable (existing `aes:` blobs remain readable).
- Added single-quote (`&#39;`) escaping to the JS `esc()` helper in `dashboard.tpl`, `ports.tpl`, and `_nav.tpl`.

## [2.0.3] - 2026-12-26

### Fixed
- Escaped the **Check for Updates** toast message with `simpleolt_toast_text()` to prevent a JS `SyntaxError` on apostrophes in Legacy's `header.tpl`.

## [2.0.2] - 2026-12-26

### Changed
- Removed custom `icon.svg` sidebar injection and switched to built-in `fa fa-server` icon so it displays consistently across all PHPNuxBill pages.
- Added a clear active state highlight to **Simple OLT** nav buttons and auto-scrolled the active tab into view on mobile.

## [2.0.1] - 2026-12-26

### Added & Changed
- Added monochrome B&W (`currentColor` cutout) OLT SVG icon (`ui/simpleolt/icon.svg`) and injected it into the **Simple OLT** sidebar menu item.
- Removed the 1-time `tbl_epon_*` → `tbl_simpleolt_*` migration block now that `tbl_simpleolt_*` is active.
- Show a friendly **You're on the latest version** message instead of an error when **Check for Updates** gets `HTTP 404`.

## [2.0.0] - 2026-12-26

### Changed
- Renamed plugin from **EPONManager** to **Simple OLT** (`simpleolt.php`, `ui/simpleolt/`, `simpleolt_*` routes/helpers/CSS, `SimpleOlt*` classes, `mhmd3010/simpleolt`).
- Renamed database tables from `tbl_epon_*` to `tbl_simpleolt_*` (`DB v4`) with automatic idempotent `RENAME TABLE` migration (also copies `epon_*` config keys to `simpleolt_*`).

## [1.9.0] - 2026-12-26

### Changed & Removed
- Switched traffic history to **Telnet-only** using existing `fetchPorts()` inside the 5-minute `--cron` (and on **Ports** page load). Removed `EponSnmpClient`, DES-CBC crypto code, and SNMP fields from **OLTs** (kept existing DB columns untouched).
- Removed the separate **History** page and nav tab (`eponmanager_history`, `history.tpl`).
- **Ports** page now opens an **inline section below the faceplate** (instead of a modal) when clicking a port, showing both **Port Details** (with live **Refresh**) and the **Traffic History** SVG chart (`24h / 7d / 30d` + Avg/Peak RX & TX).
- Fixed Telnet history polling to read `$p['port']` (in addition to `$p['name']`).

## [1.8.5] - 2026-12-26

### Changed
- Removed the redundant **Recent Samples** table from the **History** page (and dropped unused `$recentRows` data).

## [1.8.4] - 2026-12-26

### Fixed
- Fixed **History** OLT/Port dropdowns redirecting to PHPNuxBill's dashboard by adding hidden `_route` (and preserving `range`) in the GET form.

## [1.8.3] - 2026-12-26

### Fixed
- Fixed SNMP port detection when OLTs include descriptions in `ifDescr` (e.g. `GE0/1 UPLINK`, `EPON0/1 Poschim_Bankirat`) by extracting the port name before the first space.

## [1.8.2] - 2026-12-26

### Added & Fixed
- Added **pure-PHP SNMPv3 DES-CBC** privacy support (`EponSnmpClient::desCbc()` — works on OpenSSL 3 without enabling the legacy provider) and added **DES** option on the **OLTs** form.
- Broadened `epon_is_physical_port()` to recognize more OLT port naming styles (`10GE`, `XG`, `ETH`, `PON`, `SFP`, optional spaces/slashes) while still excluding `VLAN*`, `LO*`, `NULL*`, and per-ONU `:` entries.

## [1.8.1] - 2026-12-26

### Changed & Fixed
- Moved plugin files to repo root (`eponmanager.php` + `ui/eponmanager/*.tpl`, matching `dataUsage`) for official Plugin Manager compatibility, and updated `EPON_UPDATE_URL`.
- Fixed **History** `7d` / `30d` query taking the oldest 600 rows instead of the latest 600 rows (`DESC LIMIT 600` + `array_reverse`).
- Reset cached `snmp_version` on any SNMP setting edit and required Privacy Password when **SNMPv3 + AES** is selected.
- Hardened `history.tpl` chart tooltip (`textContent` + `JSON_HEX_*` encoding) and deduped source labels with `epon_format_source()`.

## [1.8.0] - 2026-12-26

### Added
- Added pure-PHP **SNMP client** (`EponSnmpClient`, zero extensions/Composer): supports **SNMPv3** (USM `MD5`/`SHA` + `AES-128`), **SNMPv2c**, and **SNMPv1**, with automatic fallback to **Telnet** (`fetchPorts()`).
- Added optional **SNMP** settings on **OLTs** add/edit form (port, v1/v2c community, v3 user/auth/priv) and SNMP status badge on the OLT table; **Test** button now checks SNMP too.
- Added `tbl_epon_port_history` (`DB v3`) recording **physical ports only** (`GE*`, `XGE*`, `SFP*`, `EPON*`, `GPON*` — skips `VLAN*` and per-ONU `EPON0/x:y`). Prefers 64-bit `ifHCInOctets`/`ifHCOutOctets` with 32-bit wrap-safe fallback.
- Added **History** page with pure-SVG crosshair chart (`24h / 7d / 30d`), Avg/Peak RX & TX summary cards, **Poll Now** button, and recent samples table.
- Added **Traffic History (days)** retention setting under **Settings → Keep Logs** (auto-pruned in `--cron`).

## [1.7.1] - 2026-12-24

### Fixed
- Fixed live ONU search failing (`Search failed.`) caused by `function_exists('Admin')` instead of `class_exists('Admin')` in `epon_require_user_json()`.

## [1.7.0] - 2026-12-22

### Security & Cleanup
- Replaced `/tmp` lock files (`0777`/`0666`) with MySQL/MariaDB advisory locks (`GET_LOCK()` / `RELEASE_LOCK()`), removing filesystem permission issues and shared-`/tmp` risks permanently.
- Removed dead `action=info` and stray duplicate `action=sync_vlans` branches from `eponmanager_olts()`, plus unused `$sysInfo` / `$sysInfoOlt` assignments.
- Deduplicated the `JOIN tbl_epon_olts` ONU loader (`epon_load_onu_with_olt()`) and the VLAN change formatter (`epon_format_vlan_change()`).
- Added lightweight `epon_require_user_json()` for live search keystrokes (skips full `epon_boot_ui()` and alert count queries).
- Replaced inline `onclick="window.location=..."` row handlers with `data-href` event delegation.

## [1.6.7] - 2026-12-22

### Added
- Added a **Back** button in the nav bar on all sub-pages (falls back to **Dashboard** when there is no browser history).

## [1.6.6] - 2026-12-22

### Changed
- Update link in **Settings** now opens **CHANGELOG.md** (**View Changelog**) instead of GitHub Releases.

## [1.6.5] - 2026-12-22

### Changed
- **VLANs** table now shows **Name**, **OLT**, **VLAN ID**, and **Mode** (removed **Enabled** column).

## [1.6.4] - 2026-12-22

### Fixed
- VLAN confirmation modal now asks for the actual numeric `vlan_id` even for `transparent` mode rows (only falls back to `transparent` if no `vlan_id` exists).

## [1.6.3] - 2026-12-22

### Changed
- Converted **ONU Detail** info and **Optical Diagnostics** sections from `<dl>` lists to zebra-striped `table-condensed table-striped` tables with right-aligned values for easier scanning.

## [1.6.2] - 2026-12-22

### Added
- Added a global **Processing…** overlay across all EPONManager pages during form submissions and page navigation (auto-clears on browser back/forward).

## [1.6.1] - 2026-12-22

### Added
- Added separate **Keep Logs** settings for **Audit Logs** and **Sync Logs** (`7`, `30`, `90`, `365` days, or `Forever`), auto-pruned during CLI `--cron`.

### Changed
- Moved the global **Search** button next to **Dashboard** in the nav bar.

## [1.6.0] - 2026-12-22

### Added
- Added **Copy** buttons next to **ONU MAC** and each **Connected Device MAC** on **ONU Detail**.
- Added **10 per page** pagination (`pagination.tpl`, `live=0` so paging doesn't re-poll the OLT) to **Recent Actions** on **ONU Detail**.
- Added **Keep / Delete logs** selector (`7d`, `30d`, `90d`, `All`) on the **Logs** page (admin-only, CSRF-protected).

### Changed
- Simplified **Logs** tables (`Date`, `User`, `OLT / ONU`, `Description`, `Result`) to match PHPNuxBill's compact log style instead of raw JSON dumps.
- Reduced nav button sizes by ~20% across desktop and mobile.

### Fixed
- Fixed `Unable to open lock file for OLT #1` caused by CLI `--cron` creating `/tmp/eponmanager_locks` as `root` with `0750` permissions; locks are now scoped by install path, created with `0777`/`0666` permissions, and fall back to `/tmp` if needed.

## [1.5.5] - 2026-12-22

### Added
- **Recent Actions** on **ONU Detail** now shows the VLAN change (`from → to`, e.g. `400 → 777`) next to `change_vlan` (works on existing history too).

## [1.5.4] - 2026-12-22

### Added
- Clicking anywhere on a result row in the **Search ONU** modal or **ONUs** table now opens its **Details** page.

## [1.5.3] - 2026-12-22

### Changed
- Made **PON** rows inside the **OLT Info** modal full-width with port description and total count.
- Rewrote [README.md](README.md) in short, simple words.

### Fixed
- Fixed MAC search stripping non-hex characters (so queries like `cc2d21kd` no longer match `cc2d21d` as a MAC).
- Fixed right-side squeezing on the **OLT Info** and **Port Details** modals on mobile.

## [1.5.2] - 2026-12-22

### Added
- Clicking an OLT's **Name** or **Model** cell on the **Dashboard** now opens its **Info** modal.

## [1.5.1] - 2026-12-22

### Changed
- Colored nav buttons using native Bootstrap 3 classes (`btn-primary`, `btn-danger`, `btn-info`, `btn-warning`, `btn-success`).
- Made the global **Search** button full-width on mobile.
- Renamed **All Severities** to **All** on the **Alerts** filter.
- Removed the **OLT Connection Tips** callout from the **OLTs** page.

### Fixed
- Fixed mobile footer overlap (`#epon_footer_brand` now stacks cleanly below PHPNuxBill's footer on narrow screens).
- Fixed mobile `.box-tools` overlapping `.box-title` on **Alerts**, **VLANs**, **Ports**, and **Logs**, and tightened header button height.

## [1.5.0] - 2026-12-22

### Changed
- Removed the **ONUs** tab from the nav bar and added an **ONUs** button after **Info** on each Dashboard OLT row.
- Added relative **Last Sync** time (`Xs ago`) on the Dashboard OLT table and removed the duplicate **OLT Sync Status** table from **Settings**.
- **Alerts** nav badge now counts only **Critical** open alerts.
- Changing an ONU's VLAN now opens PHPNuxBill's **SweetAlert2** confirmation requiring you to type the target VLAN ID (or `transparent`).
- Removed the circle icon from the **Online / Offline** badge and removed `(click Refresh)` text on **ONU Detail**.

### Fixed
- Preserved saved `vendor`, `model`, `hw_ver`, `sw_ver`, `description`, and `type` in `tbl_epon_onus` during sync (`COALESCE`) so offline ONUs keep displaying their hardware info from the DB.

## [1.4.2] - 2026-12-22

### Added
- Added OLT-style bracket headers (`┌─ PON ─┐` / `┌─ GE / Uplink ─┐`) above port groups on the **Ports** faceplate.

### Fixed
- Applied PHPNuxBill's configured `$config['timezone']` in CLI `--cron` so sync timestamps match local time instead of UTC (`6h ago` offset).
- Re-enabled transition-based `epon_check_ports_alerts()` on **Ports** page load and single-port modal refresh so plugging/unplugging triggers `🟢 Up` / `🔴 Down` Telegram notifications immediately without spamming unused ports.

## [1.4.1] - 2026-12-22

### Changed
- Removed the cached `Online` / `Offline` column from the global **Search ONU** modal results (status is checked live when opening **Details**).
- Shortened the offline banner on **ONU Detail** to **ONU is offline.**

## [1.4.0] - 2026-12-22

### Added
- Added clickable **per-PON online/offline cards** inside the **OLT Info** modal linking straight to that OLT's PON on the **ONUs** page.
- Added a global **Search** button and live search modal in the nav bar (shown on every page; queries after 2+ characters with contiguous MAC/connected-MAC/description matching).
- Added a **Refresh** button inside the **Port Details** modal to re-fetch live data for just that port in place.

## [1.3.8] - 2026-12-22

### Added
- Added recovery events and Telegram notifications when an **OLT** (`🟢 OLT is Online`) or **port** (`🟢 Port <port> is Up`) comes back up after being down.
- Added minimal `🔴` / `🟢` indicators to OLT and port Telegram alerts.

## [1.3.7] - 2026-12-22

### Added
- Added a severity filter dropdown (`All Severities`, `Critical`, `Warning`, `Info`) on the **Alerts** page, preserved across **Open/Resolved** toggle and pagination.

## [1.3.6] - 2026-12-22

### Fixed
- **Port Down alerts** now trigger only on a real `up → down` transition (tracked per OLT in `epon_port_states`), so unused ports and resolved alerts stay silent.
- Stopped triggering port alert checks when switching OLTs on the **Ports** page (runs during sync only).
- **ONU offline** and **Rx red** alerts now trigger once when crossing the 2-sync threshold (`=== 2`), so manually resolved alerts don't re-appear on the next sync while the ONU stays in the same state.

## [1.3.5] - 2026-12-22

### Fixed
- Moved the **OLT Info** and **Port Details** modals inside `.epon-wrap` (so plugin styles and `overscroll-behavior: contain` apply), sized them cleanly (`max-width: 440px` / `460px`), and switched rows to compact two-column `table-condensed` layouts with no empty stacked space.

## [1.3.4] - 2026-12-22

### Changed
- Made the **ONUs** table compact (`table-bordered table-condensed`, tighter `6px 10px` cell padding, `btn-xs` **Details**) matching PHPNuxBill's **Activation History** table, and tightened the filter bar so **Search** stays on one row.

## [1.3.3] - 2026-12-22

### Changed
- Moved OLT **Info** into a modal on the **Dashboard** (button placed before **Sync Now**).
- Removed **Add VLAN** and **Delete** from the **VLANs** page for now (synced full-width table).
- Simplified the **Ports** faceplate: borderless port jacks with no LED dots in a single horizontally scrollable row on both mobile and desktop, removed the table below, and added a **Port Details** modal on click.

## [1.3.2] - 2026-12-22

### Added
- Added a responsive inline-SVG **OLT faceplate** on the **Ports** page with distinct **SFP/PON** and **RJ45 Ethernet** jacks, live glowing green/red LEDs, and click-to-highlight table rows.

## [1.3.1] - 2026-12-22

### Added
- Added **`port_down`** alerts and one-time Telegram notifications (`{OLT}: Port {port} is Down`) checked during sync and **Ports** refresh (auto-resolves when the port comes back up).

### Changed
- Removed the helper description paragraph from the **Scheduled Sync** card in **Settings**.

## [1.3.0] - 2026-12-22

### Added
- Added a **Ports** page (`eponmanager_ports`) to view live PON and uplink/SFP port status, description, speed, live Rx/Tx rate, total Rx/Tx bytes, and error counts from the OLT.

### Changed
- On **ONU Detail**, moved **Reboot ONU** into the **Optical Diagnostics** header and **Clear MAC** into the **Connected Devices** header, keeping **Support Actions** focused on **VLAN** and **Description**.

## [1.2.5] - 2026-12-22

### Changed
- Renamed the ONUs table **Open** button to **Details** (no icon).
- Opening **Details** now automatically pulls live ONU data from the OLT and saves it to the database (just like `oltman`). The **Refresh** button stays available to re-pull anytime.

## [1.2.4] - 2026-12-22

### Added
- Added an **Info** button on **OLTs** to view live System Info (model, serial number, HW/SW version, uptime, and memory usage %).
- Sends a Telegram notification once when an OLT goes offline using PHPNuxBill's `Message::sendTelegram()` (with CLI `--cron` fallback).

### Changed
- Shortened the offline OLT alert message to **OLT is Offline**.
- **Current VLAN** badge on ONU detail now shows `{vlan_name} {vlan_id} Pri {pri} {mode}` (e.g. `ISP-Main 400 Pri 1 Tag`).

### Fixed
- **Refresh** on an offline ONU now updates status to `offline`, resets uptime, keeps saved device info (`vendor`, `model`, `distance`, `last offline`), clears stale live optical and connected device readings, and shows an info notice instead of a failure error.

## [1.2.3] - 2026-12-22

### Added
- Added **Sync VLANs** on the **VLANs** page (`show vlan`) to import EPON VLANs from an OLT without overwriting existing profiles.
- Added a **Connected Devices** table on the ONU detail page showing learned device MAC and VLAN.

### Changed
- Dashboard now shows only **Critical** alerts, and the **Alerts** nav link shows the open count in a red badge (`bg-red`).
- Split **Distance** and **Uptime** into separate columns in a single-row scrollable **ONUs** table.
- Simplified **Support Actions** on ONU detail (removed `profile` wording and clutter) and renamed **Refresh Live** to **Refresh**.

### Fixed
- **Refresh** now fetches live ONU status (`uptime`, `distance`, `status`, `last offline`) alongside optical stats, VLAN, and connected devices.
- Added `terminal length 0` and guarded `exit` cleanup in `fetchOnuLive()` to prevent `Connection closed before OLT prompt returned.` errors.

## [1.2.2] - 2026-12-21

### Added
- Added **Sync VLANs** on the **VLANs** page (`show vlan` via read-only allowlist) to pull EPON VLANs straight from an OLT into `tbl_epon_isps` without overwriting existing profiles.
- Added an **Edit** button on the **OLTs** page so you can update host, port, username, model, or passwords without deleting and re-adding (blank password fields keep the saved value).
- Added **10 per page** pagination using PHPNuxBill's built-in `pagination.tpl` (`p` param) across **ONUs**, **Alerts**, **Logs**, **OLTs**, and **VLANs**, preserving active filters.
- Added a **PON** filter dropdown on the **ONUs** page that updates based on the selected OLT.
- Added a **Resolve All** button on the **Alerts** page.

### Changed
- Simplified the **ONUs** table: separated **ONU ID** and **Description** columns, removed the **Rx Signal** column (plain colored text on ONU Detail only), and removed status dots.
- Renamed **Ack** to **Resolve** on **Alerts** so open alerts resolve in one click.
- Compacted the Dashboard stats cards, hid the OLT `host:port` subline on Dashboard, removed **FW** from the `Model` column, removed the **Model hint** field from the Add/Edit OLT form (model is auto-detected from the OLT), and renamed **Manage OLTs** to **OLTs** (no icon).

### Fixed
- Fixed CLI cron (`eponmanager.php --cron`) crashing with `Cannot redeclare function epon_migrate_schema()` by loading `config.php` and `system/orm.php` directly instead of `init.php` (Legacy's `init.php` uses `include()` on `system/plugin/*.php`).
- Fixed OLT model detection by entering `configure terminal` before `show version` in `identify()` and matching more VSOL model labels (works on both **Test** and **Sync Now**).
- Fixed the awkward `Connected: ()` message when testing an OLT with no detected model/version.
- Fixed JS `SyntaxError` on Legacy toast notifications when error messages contained newlines, single quotes, or backslashes.
- Escaped `-` in the ONU description `pattern` (`[A-Za-z0-9._@\-]+`) to prevent regex errors in modern browsers.

## [1.2.1] - 2026-12-21

### Fixed
- Moved `eponmanager.php` and `ui/` inside `plugin/` so PHPNuxBill Legacy's Plugin Manager installs the plugin properly instead of silently skipping files.
- Switched **Check for Updates** from the rate-limited GitHub REST API (`api.github.com/tags`, which returned `HTTP 403`) to `raw.githubusercontent.com/mhmd3010/eponmanager/master/plugin/eponmanager.php`, and added a clearer HTTP 403 message.
- Telnet login and commands now send `\r\n` line endings (CR+LF), and error messages clearly say whether the **login password** or **enable password** failed.

## [1.2.0] - 2026-12-21

### Changed
- Flattened the plugin into a single `eponmanager.php` file at the repo root plus namespaced `ui/eponmanager/*.tpl` templates, targeting PHPNuxBill Legacy cleanly like other flat plugins.
- Inlined the scoped `.epon-wrap` CSS inside `ui/eponmanager/_nav.tpl` so there is no separate `assets/` folder.
- Merged scheduled sync into `eponmanager.php --cron` so there is no separate `includes/` folder.
- Updated **Check for Updates** to read GitHub tags directly (no `plugin.json` required) and removed the unused update check call from `epon_boot_ui()`.

### Removed
- Removed `plugin/` subfolder, `plugin.json`, `includes/`, `controllers/`, and `assets/`.

## [1.1.2] - 2026-12-21

### Removed
- Removed unused test transport helpers (`EponFakeTransport` and `$overrideTransport`) so all code paths run directly on `EponTelnetTransport`.

### Changed
- Simplified `README.md` wording and removed repetitive brand mentions.

## [1.1.1] - 2026-12-21

### Fixed
- Sync now uses a non-blocking per-OLT lock (`LOCK_EX | LOCK_NB`), so if a sync is already running for that OLT, overlapping cron runs or manual **Sync Now** clicks skip immediately instead of waiting and running again (and never trigger false failure alerts).

### Changed
- Reorganized the **Settings** page into balanced equal-height **Plugin Updates** and **Scheduled Sync** cards, added a **Copy** button for the cron command and a quick **Sync Logs** link, and removed duplicate path and callout text.

## [1.1.0] - 2026-12-21

### Added
- Added a dedicated **Settings** page (`eponmanager_settings`, admin-only) with installed/latest version info, **Check for Updates**, ready-to-copy cron command, and **Last Sync** status (`Xs / Xm / Xh ago`) per OLT.
- Added `epon_time_ago()` helper for human-friendly sync timestamps.

### Changed
- Moved the version badge, **Update Check** button, and cron command out of the navigation bar and OLTs page so daily pages stay clean and focused.

## [1.0.4] - 2026-12-21

### Fixed
- Update check now uses cURL (with `file_get_contents()` fallback) and reports real connection errors instead of falsely saying "up to date" when GitHub is unreachable or times out.
- Fixed "Update available" toast showing a red error icon (both Legacy and Ultimate treat any non-`'s'` `r2()` status as `error`).

## [1.0.3] - 2026-12-21

### Added
- Added plugin footer credit (`EPONManager | Mahmud | V 1.0.3`) matching `dataUsage` across all plugin pages.
- Added the exact ready-to-copy cron sync command inside the OLTs info box using `EPON_PLUGIN_DIR`.

## [1.0.2] - 2026-12-21

### Security
- Switched to a dedicated session CSRF token so forms are always protected on both Legacy and Ultimate (even when global `csrf_enabled` is off, and unaffected by Legacy rotating its CSRF token on every request).
- Restricted alert acknowledge (`POST`) to `SuperAdmin`, `Admin`, and `Support` (keeping `Report` strictly read-only) and hid the Ack button for read-only users.

### Changed
- Reorganized plugin files into `plugin/` so **both** Legacy (`pluginmanager.php` GitHub URL & ZIP) and Ultimate (`ExtensionInstaller.php` native Folder plugin) install straight from `https://github.com/mhmd3010/eponmanager`.
- Moved cron script to `plugin/includes/epon_cron.php` and removed `install.php` / `uninstall.php` so Legacy's `glob('system/plugin/*.php')` only ever auto-loads `eponmanager.php`.
- Namespaced internal files (`includes/epon_*.php`, `controllers/epon_admin.php`, `ui/eponmanager/*.tpl`) so Legacy flat installs in `system/plugin/` never clash with other plugins like `dataUsage`.

### Fixed
- Made CSS URL and `epon_cron.php` locate PHPNuxBill dynamically so both flat Legacy installs (`system/plugin/`) and Ultimate folder installs (`system/plugin/eponmanager/`) work with zero path errors.
- Added `epon_url()` helper so redirect URLs with query parameters work safely whether URL rewriting is enabled or not.
- Lowered update-check HTTP timeout to 2 seconds so offline servers don't stall admin pages.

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
