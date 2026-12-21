# EPONManager — Agent & Developer Guidelines

## Architecture (Flat Legacy Plugin)

| File | Responsibility |
|---|---|
| `eponmanager.php` | Single runtime PHP file at repo root: idempotency guard, `EPON_MANAGER_VERSION`, `EPON_DB_VERSION`, `EPON_PLUGIN_DIR`, schema (`tbl_epon_*`), RBAC, encryption, non-blocking per-OLT lock, Telnet transport (`fsockopen()`), read-only allowlist, VSOL/CTC EPON parser & driver, alerts engine, sync worker, ONU actions, admin routes, menu registration, and `--cron` CLI entry point |
| `ui/eponmanager/*.tpl` | Native AdminLTE / Bootstrap 3 Smarty templates (namespaced so Legacy flat installs never collide with other plugins). `_nav.tpl` inlines the minimal scoped CSS under `.epon-wrap` |

## Legacy Compatibility Rules
- Keep **only `eponmanager.php`** and **`ui/eponmanager/*.tpl`** at the repo root so Legacy `pluginmanager.php` (GitHub URL + ZIP) installs cleanly with zero extra folders (`includes/`, `controllers/`, `assets/`, `plugin.json`).
- Keep the idempotency guard at the top of `eponmanager.php`.
- Resolve templates explicitly via `EPON_PLUGIN_DIR . '/ui/eponmanager/*.tpl'`.
- Never use core `Csrf::` for plugin POSTs — use `epon_csrf_token()` / `epon_verify_csrf()` (`$_SESSION['epon_csrf']`) because Legacy rotates `Csrf::generateAndStoreToken()` on every call.
- Do not introduce Composer dependencies; transport uses native `fsockopen()`.
- Scheduled sync runs via `php /path/to/phpnuxbill/system/plugin/eponmanager.php --cron`.

## Hard Safety Rules
1. Never connect to a real OLT without user confirmation.
2. Never send unvalidated user text into OLT commands. Descriptions must match `/^[A-Za-z0-9._@-]{1,32}$/`.
3. Read/sync paths MUST be wrapped in `EponReadOnlyTransport`.
4. Parameterized PDO queries only (`ORM::get_db()`).
5. Always hold `epon_with_lock($oltId, ...)` around OLT I/O (`nonBlocking: true` for syncs).
6. Every write action must record a row in `tbl_epon_audit_log`.

## UI & CSS Rules
- Use native PHPNuxBill AdminLTE / Bootstrap 3 classes only (`.box`, `.row`/`.col-*`, `.small-box`, `.table-responsive`, `.btn`, `.label`, `.form-group`, `.form-control`, `.alert`, `.modal`).
- Never override theme colors, backgrounds, or fonts in `_nav.tpl`'s inline `<style>`.
- Always pair status/signal colors with text/icon (WCAG 1.4.1).
- Use `tabular-nums` for optical readings, MACs, counters, distances, and timestamps.
- Ensure mobile inputs stay `>= 16px` (`@media (max-width: 767px)`), hover effects sit inside `@media (hover: hover)`, and every input has an explicit `<label for>`.

## Versioning & Git Workflow
- **Only commit on `dev`.** Never commit directly to `master` (merge `dev` → `master` on release only).
- **Keep history clean:** squash follow-up/trial-and-error edits into the current unpushed commit instead of leaving tiny fragmented commits or separate `bump version` commits.
- **Every release/fix batch gets its own version & tag:** bump `EPON_MANAGER_VERSION` in `eponmanager.php`, update `CHANGELOG.md` under that version heading, commit once, and tag `vMAJOR.MINOR.PATCH` on `dev`.
- Increment `EPON_DB_VERSION` and keep `epon_migrate_schema()` idempotent whenever adding/altering tables or columns.
- **Commit messages:** short, consistent, human-like (e.g. `flatten plugin to single eponmanager.php (v1.2.0)`).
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
