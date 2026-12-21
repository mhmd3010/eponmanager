# EPONManager — Agent & Developer Guidelines

## Architecture (Deep Modules, Zero Bloat)

| File | Responsibility |
|---|---|
| `plugin/plugin.json` | Ultimate manifest (metadata, routes, menus, `update_url`, `github`, `requires_*`) |
| `plugin/eponmanager.php` | Entry point (only `.php` file at `plugin/` root): idempotency guard, `EPON_MANAGER_VERSION`, `EPON_DB_VERSION`, `EPON_PLUGIN_DIR`, dual `register_route()` / `register_menu()` |
| `plugin/includes/epon_core.php` | Schema (`tbl_epon_*`), RBAC (`epon_is_admin`, `epon_can_debug`, `epon_can_view`), encryption (`epon_encrypt`/`epon_decrypt`), `epon_with_lock`, `epon_utf8`, `epon_signal_meta`, `epon_audit_log`, `epon_check_update`, CSRF, `epon_url` |
| `plugin/includes/epon_transport.php` | `EponTransport`, `EponReadOnlyTransport` (allowlist), `EponSessionReader`, `EponTelnetTransport` (`fsockopen`), `EponFakeTransport` |
| `plugin/includes/epon_drivers.php` | `EponVsolParser`, `EponVsolDriver` (supports both `V1601E` and `V1600D` / `EPON-OLT`), `epon_driver_for_olt()` |
| `plugin/includes/epon_engine.php` | `EponSyncWorker`, `EponAlertsEngine`, `EponOnuActions` (Change VLAN w/ verify+rollback, Edit Description, Reboot ONU, Clear MAC) |
| `plugin/includes/epon_cron.php` | CLI sync entry point (inside `includes/` so Legacy `glob('system/plugin/*.php')` never auto-loads it; auto-detects flat and folder paths) |
| `plugin/controllers/epon_admin.php` | Flat dispatcher for all routes with early returns, RBAC, CSRF |
| `plugin/ui/eponmanager/*.tpl` | Native AdminLTE / Bootstrap 3 Smarty templates (namespaced so Legacy flat installs never collide with other plugins) |
| `plugin/assets/epon.css` | Minimal scoped polish under `.epon-wrap` only (no color/bg/font overrides) |

## Dual Compatibility Rules (Legacy + Ultimate)
- Keep all plugin runtime files under `plugin/` so **both** Legacy `pluginmanager.php` (GitHub URL + ZIP) and Ultimate `ExtensionInstaller.php` (native Folder plugin via `plugin/plugin.json`) install straight from `https://github.com/mhmd3010/eponmanager`.
- **Only `plugin/eponmanager.php` may sit directly inside `plugin/`.** Never put `install.php`, `uninstall.php`, or cron scripts directly in `plugin/` because Legacy auto-includes every `system/plugin/*.php` on every request.
- Prefix all internal files (`includes/epon_*.php`, `controllers/epon_admin.php`, `ui/eponmanager/*.tpl`, `assets/epon.css`) so Legacy flat installs never collide with other plugins like `dataUsage`.
- Keep the idempotency guard at top of `eponmanager.php`.
- Always check `function_exists('register_route')` before calling it; only call `register_menu()` for the main sidebar entry when `!function_exists('register_route')` (otherwise Ultimate registers it twice from `plugin.json` + PHP).
- Resolve plugin paths via `EPON_PLUGIN_DIR` and load Smarty templates explicitly from `EPON_PLUGIN_DIR . '/ui/eponmanager/*.tpl'`.
- Never use core `Csrf::` for plugin POSTs — use `epon_csrf_token()` / `epon_verify_csrf()` (`$_SESSION['epon_csrf']`) because Legacy rotates `Csrf::generateAndStoreToken()` on every call.
- Do not introduce Composer dependencies; transport uses native `fsockopen()`.

## Hard Safety Rules
1. Never connect to a real OLT during development or tests — use `EponFakeTransport` and fixtures.
2. Never send unvalidated user text into OLT commands. Descriptions must match `/^[A-Za-z0-9._@-]{1,32}$/`.
3. Read/sync paths MUST be wrapped in `EponReadOnlyTransport`.
4. Parameterized PDO queries only (`ORM::get_db()`).
5. Always hold `epon_with_lock($oltId, ...)` around OLT I/O.
6. Every write action must record a row in `tbl_epon_audit_log`.

## UI & CSS Rules
- Use native PHPNuxBill AdminLTE / Bootstrap 3 classes only (`.box`, `.row`/`.col-*`, `.small-box`, `.table-responsive`, `.btn`, `.label`, `.form-group`, `.form-control`, `.alert`, `.modal`).
- Never override theme colors, backgrounds, or fonts in `assets/epon.css`.
- Always pair status/signal colors with text/icon (WCAG 1.4.1).
- Use `tabular-nums` for optical readings, MACs, counters, distances, and timestamps.
- Ensure mobile inputs stay `>= 16px` (`@media (max-width: 767px)`), hover effects sit inside `@media (hover: hover)`, and every input has an explicit `<label for>`.

## Versioning & Git Workflow
- **Only commit on `dev`.** Never commit directly to `master` (merge `dev` → `master` on release only).
- **Keep history clean:** squash follow-up/trial-and-error edits into the current unpushed commit instead of leaving tiny fragmented commits or separate `bump version` commits.
- **Every release/fix batch gets its own version & tag:** bump `EPON_MANAGER_VERSION` (`eponmanager.php`) and `"version"` (`plugin.json`) together, update `CHANGELOG.md` under that version heading, commit once, and tag `vMAJOR.MINOR.PATCH` on `dev`.
- Increment `EPON_DB_VERSION` and keep `epon_migrate_schema()` idempotent whenever adding/altering tables or columns.
- **Commit messages:** short, consistent, human-like (e.g. `fix ultimate compatibility, callouts, and mobile nav (v1.0.1)`).
- **`CHANGELOG.md`:** describe every change clearly in simple, human-like words.

## File Header Comment
Every PHP file must start with:
```php
/**
 *  Bismillahir Rahmanir Rahim
 *
 *  PHP Mikrotik Billing (https://github.com/hotspotbilling/phpnuxbill/)
 *  by https://t.me/ibnux
 *
 *  EPONManager Plugin by Mahmud
 *  GitHub: https://github.com/mhmd3010
 *  Telegram: https://t.me/mhmd_3010
 **/
```
