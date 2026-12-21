<?php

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

if (!defined('EPON_MANAGER_VERSION')) {
    return;
}

function epon_migrate_schema(bool $force = false): void
{
    global $config;
    $installed = (int) ($config['epon_db_version'] ?? 0);
    if (!$force && $installed >= EPON_DB_VERSION) {
        return;
    }

    $pdo = ORM::get_db();
    $ddl = [
        "CREATE TABLE IF NOT EXISTS tbl_epon_olts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            host VARCHAR(255) NOT NULL,
            port SMALLINT UNSIGNED NOT NULL DEFAULT 23,
            transport VARCHAR(16) NOT NULL DEFAULT 'telnet',
            username VARCHAR(100) NOT NULL,
            password_enc TEXT NOT NULL,
            enable_enc TEXT NULL,
            model VARCHAR(64) NULL,
            sw_version VARCHAR(64) NULL,
            last_sync_at DATETIME NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'unknown'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS tbl_epon_isps (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            olt_id INT UNSIGNED NULL,
            name VARCHAR(100) NOT NULL,
            mode VARCHAR(16) NOT NULL,
            vlan_id SMALLINT UNSIGNED NULL,
            pri TINYINT UNSIGNED NOT NULL DEFAULT 1,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            sort INT NOT NULL DEFAULT 0,
            KEY idx_epon_isps_olt (olt_id, enabled)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS tbl_epon_onus (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            olt_id INT UNSIGNED NOT NULL,
            pon TINYINT UNSIGNED NOT NULL,
            onu_id SMALLINT UNSIGNED NOT NULL,
            mac VARCHAR(17) NOT NULL,
            mac_norm CHAR(12) NOT NULL,
            connected_macs TEXT NULL,
            connected_macs_norm TEXT NULL,
            status VARCHAR(16) NOT NULL,
            distance_m INT UNSIGNED NOT NULL DEFAULT 0,
            uptime_sec INT UNSIGNED NOT NULL DEFAULT 0,
            last_reg_at DATETIME NULL,
            last_dereg_at DATETIME NULL,
            last_dereg_reason VARCHAR(64) NULL,
            vendor VARCHAR(32) NULL,
            model VARCHAR(64) NULL,
            hw_ver VARCHAR(64) NULL,
            sw_ver VARCHAR(64) NULL,
            description VARCHAR(128) NULL,
            type VARCHAR(64) NULL,
            rx_dbm DECIMAL(6,2) NULL,
            tx_dbm DECIMAL(6,2) NULL,
            temp_c DECIMAL(6,2) NULL,
            volt_v DECIMAL(6,2) NULL,
            bias_ma DECIMAL(6,2) NULL,
            vlan_mode VARCHAR(16) NULL,
            pvid SMALLINT UNSIGNED NULL,
            pri TINYINT UNSIGNED NULL,
            isp_id INT UNSIGNED NULL,
            vlan_checked_at DATETIME NULL,
            first_seen DATETIME NOT NULL,
            last_seen DATETIME NOT NULL,
            missing_since DATETIME NULL,
            UNIQUE KEY uq_epon_onus_olt_pon_onu (olt_id, pon, onu_id),
            KEY idx_epon_onus_mac_norm (mac_norm),
            KEY idx_epon_onus_olt_missing (olt_id, missing_since)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS tbl_epon_onu_metrics (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            onu_id BIGINT UNSIGNED NOT NULL,
            ts DATETIME NOT NULL,
            status VARCHAR(16) NOT NULL,
            rx_dbm DECIMAL(6,2) NULL,
            tx_dbm DECIMAL(6,2) NULL,
            distance_m INT UNSIGNED NOT NULL DEFAULT 0,
            KEY idx_epon_metrics_onu_ts (onu_id, ts)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS tbl_epon_onu_alert_state (
            onu_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            offline_streak INT UNSIGNED NOT NULL DEFAULT 0,
            rx_red_streak INT UNSIGNED NOT NULL DEFAULT 0,
            rx_ok_streak INT UNSIGNED NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS tbl_epon_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ts DATETIME NOT NULL,
            type VARCHAR(32) NOT NULL,
            severity VARCHAR(16) NOT NULL,
            olt_id INT UNSIGNED NOT NULL,
            pon TINYINT UNSIGNED NULL,
            onu_id SMALLINT UNSIGNED NULL,
            group_key VARCHAR(128) NULL,
            message VARCHAR(255) NOT NULL,
            acked_by INT UNSIGNED NULL,
            acked_at DATETIME NULL,
            resolved_at DATETIME NULL,
            KEY idx_epon_events_group (group_key, resolved_at),
            KEY idx_epon_events_open (resolved_at, ts)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS tbl_epon_sync_runs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            olt_id INT UNSIGNED NOT NULL,
            started_at DATETIME NOT NULL,
            finished_at DATETIME NOT NULL,
            ok TINYINT(1) NOT NULL,
            `rows` INT UNSIGNED NOT NULL DEFAULT 0,
            error TEXT NULL,
            KEY idx_epon_sync_olt_id (olt_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS tbl_epon_audit_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ts DATETIME NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            username VARCHAR(100) NULL,
            ip VARCHAR(45) NOT NULL,
            action VARCHAR(32) NOT NULL,
            olt_id INT UNSIGNED NULL,
            pon TINYINT UNSIGNED NULL,
            onu_id SMALLINT UNSIGNED NULL,
            mac VARCHAR(17) NULL,
            before_json TEXT NULL,
            after_json TEXT NULL,
            commands_json TEXT NULL,
            raw_output MEDIUMTEXT NULL,
            result VARCHAR(16) NOT NULL,
            error TEXT NULL,
            linked_id BIGINT UNSIGNED NULL,
            KEY idx_epon_audit_ts (ts),
            KEY idx_epon_audit_olt (olt_id, pon, onu_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($ddl as $sql) {
        $pdo->exec($sql);
    }

    epon_set_config('epon_db_version', (string) EPON_DB_VERSION);
    $config['epon_db_version'] = (string) EPON_DB_VERSION;
}

function epon_set_config(string $key, string $value): void
{
    $row = ORM::for_table('tbl_appconfig')->where('setting', $key)->find_one();
    if ($row) {
        $row->value = $value;
        $row->save();
        return;
    }
    $row = ORM::for_table('tbl_appconfig')->create();
    $row->setting = $key;
    $row->value = $value;
    $row->save();
}

function epon_is_admin(array|object $admin): bool
{
    return in_array($admin['user_type'] ?? '', ['SuperAdmin', 'Admin'], true);
}

function epon_can_debug(array|object $admin): bool
{
    return in_array($admin['user_type'] ?? '', ['SuperAdmin', 'Admin', 'Support'], true);
}

function epon_can_view(array|object $admin): bool
{
    return in_array($admin['user_type'] ?? '', ['SuperAdmin', 'Admin', 'Support', 'Report'], true);
}

function epon_normalize_mac(string $mac): string
{
    return strtolower((string) preg_replace('/[^0-9a-fA-F]/', '', $mac));
}

function epon_utf8(?string $value): ?string
{
    if ($value === null) {
        return null;
    }
    if (function_exists('mb_check_encoding') && mb_check_encoding($value, 'UTF-8')) {
        return $value;
    }
    $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
    return $clean === false ? preg_replace('/[^\x09\x0A\x0D\x20-\x7E]/', '', $value) : $clean;
}

function epon_utf8_nn(string $value): string
{
    return epon_utf8($value) ?? '';
}

function epon_encryption_key(): string
{
    global $config, $db_pass, $db_name;
    $stored = (string) ($config['epon_crypto_key'] ?? '');
    if ($stored !== '') {
        $decoded = base64_decode($stored, true);
        if (is_string($decoded) && strlen($decoded) === 32) {
            return $decoded;
        }
    }

    if (class_exists('ORM')) {
        $key = random_bytes(32);
        epon_set_config('epon_crypto_key', base64_encode($key));
        $config['epon_crypto_key'] = base64_encode($key);
        return $key;
    }

    return hash('sha256', ($db_pass ?? '') . '|' . ($db_name ?? '') . '|eponmanager', true);
}

function epon_encrypt(string $plaintext): string
{
    $key = epon_encryption_key();
    if (function_exists('sodium_crypto_secretbox')) {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($plaintext, $nonce, $key);
        return 'sod:' . base64_encode($nonce . $cipher);
    }

    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return 'aes:' . base64_encode($iv . $cipher);
}

function epon_decrypt(?string $encoded): string
{
    if ($encoded === null || $encoded === '') {
        return '';
    }
    $key = epon_encryption_key();

    if (str_starts_with($encoded, 'sod:') && function_exists('sodium_crypto_secretbox_open')) {
        $raw = base64_decode(substr($encoded, 4), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Corrupted encrypted credential.');
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open($cipher, $nonce, $key);
        if ($plain === false) {
            throw new RuntimeException('Failed to decrypt OLT credential.');
        }
        return $plain;
    }

    if (str_starts_with($encoded, 'aes:')) {
        $raw = base64_decode(substr($encoded, 4), true);
        if ($raw === false || strlen($raw) <= 16) {
            throw new RuntimeException('Corrupted encrypted credential.');
        }
        $plain = openssl_decrypt(substr($raw, 16), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, substr($raw, 0, 16));
        if ($plain === false) {
            throw new RuntimeException('Failed to decrypt OLT credential.');
        }
        return $plain;
    }

    throw new RuntimeException('Unsupported credential encoding.');
}

final class EponLockBusyException extends RuntimeException
{
}

function epon_with_lock(int $oltId, callable $fn, bool $nonBlocking = false): mixed
{
    $dir = sys_get_temp_dir() . '/eponmanager_locks';
    if (!is_dir($dir)) {
        @mkdir($dir, 0770, true);
    }
    $path = $dir . '/olt_' . $oltId . '.lock';
    $fh = @fopen($path, 'c+');
    if (!is_resource($fh)) {
        throw new RuntimeException("Unable to open lock file for OLT #{$oltId}.");
    }
    $flags = $nonBlocking ? (LOCK_EX | LOCK_NB) : LOCK_EX;
    if (!flock($fh, $flags)) {
        fclose($fh);
        if ($nonBlocking) {
            throw new EponLockBusyException("Sync already in progress for OLT #{$oltId}.");
        }
        throw new RuntimeException("Unable to acquire lock for OLT #{$oltId}.");
    }
    try {
        return $fn();
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function epon_signal_color(?float $rxDbm): string
{
    if ($rxDbm === null) {
        return 'grey';
    }
    if ($rxDbm >= -24.0 && $rxDbm <= -10.0) {
        return 'green';
    }
    if (($rxDbm >= -26.0 && $rxDbm < -24.0) || ($rxDbm > -10.0 && $rxDbm <= -7.0)) {
        return 'yellow';
    }
    return 'red';
}

function epon_signal_meta(?float $rxDbm): array
{
    $color = epon_signal_color($rxDbm);
    return match ($color) {
        'green' => ['color' => 'green', 'class' => 'label-success', 'label' => 'Good', 'icon' => 'fa-check-circle'],
        'yellow' => ['color' => 'yellow', 'class' => 'label-warning', 'label' => 'Warn', 'icon' => 'fa-exclamation-triangle'],
        'red' => ['color' => 'red', 'class' => 'label-danger', 'label' => 'Weak', 'icon' => 'fa-times-circle'],
        default => ['color' => 'grey', 'class' => 'label-default', 'label' => 'No Signal', 'icon' => 'fa-circle-o'],
    };
}

function epon_format_uptime(int $seconds): string
{
    if ($seconds <= 0) {
        return '—';
    }
    $days = intdiv($seconds, 86400);
    $hours = intdiv($seconds % 86400, 3600);
    $mins = intdiv($seconds % 3600, 60);
    if ($days > 0) {
        return "{$days}d {$hours}h {$mins}m";
    }
    if ($hours > 0) {
        return "{$hours}h {$mins}m";
    }
    return "{$mins}m";
}

function epon_time_ago(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return 'Never';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $diff = max(0, time() - $ts);
    if ($diff < 60) {
        return "{$diff}s ago";
    }
    if ($diff < 3600) {
        return intdiv($diff, 60) . 'm ago';
    }
    if ($diff < 86400) {
        return intdiv($diff, 3600) . 'h ago';
    }
    return intdiv($diff, 86400) . 'd ago';
}

function epon_audit_log(
    PDO $pdo,
    int $userId,
    string $username,
    string $ip,
    string $action,
    string $result,
    ?int $oltId = null,
    ?int $pon = null,
    ?int $onuId = null,
    ?string $mac = null,
    ?array $before = null,
    ?array $after = null,
    array $commands = [],
    string $rawOutput = '',
    ?string $error = null,
    ?int $linkedId = null
): int {
    $stmt = $pdo->prepare(
        'INSERT INTO tbl_epon_audit_log (
            ts, user_id, username, ip, action, olt_id, pon, onu_id, mac,
            before_json, after_json, commands_json, raw_output, result, error, linked_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        date('Y-m-d H:i:s'),
        $userId,
        epon_utf8($username),
        substr($ip, 0, 45),
        $action,
        $oltId,
        $pon,
        $onuId,
        $mac,
        $before !== null ? json_encode($before) : null,
        $after !== null ? json_encode($after) : null,
        $commands !== [] ? json_encode($commands) : null,
        epon_utf8($rawOutput),
        $result,
        epon_utf8($error),
        $linkedId,
    ]);
    return (int) $pdo->lastInsertId();
}

function epon_fetch_url(string $url, int $timeout = 8): array
{
    $ua = 'EPONManager/' . EPON_MANAGER_VERSION;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => $ua,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (is_string($body) && $body !== '' && $code >= 200 && $code < 300) {
            return ['ok' => true, 'body' => $body, 'error' => null];
        }
        return ['ok' => false, 'body' => '', 'error' => $err !== '' ? $err : "HTTP {$code}"];
    }

    $ctx = stream_context_create(['http' => [
        'timeout' => $timeout,
        'ignore_errors' => true,
        'user_agent' => $ua,
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    if (is_string($body) && $body !== '') {
        return ['ok' => true, 'body' => $body, 'error' => null];
    }
    return ['ok' => false, 'body' => '', 'error' => 'Request failed'];
}

function epon_check_update(bool $force = false): array
{
    global $config;
    $now = time();
    $checkedAt = (int) ($config['epon_update_checked_at'] ?? 0);
    $latest = (string) ($config['epon_latest_version'] ?? '');
    $ok = true;
    $error = null;

    if ($force || $checkedAt === 0 || ($now - $checkedAt) >= 21600) {
        $res = epon_fetch_url(EPON_UPDATE_URL, $force ? 8 : 3);
        if ($res['ok']) {
            $json = json_decode($res['body'], true);
            if (is_array($json) && isset($json['version']) && is_string($json['version'])) {
                $latest = ltrim(trim($json['version']), 'vV');
            } else {
                $ok = false;
                $error = 'Invalid manifest JSON';
            }
        } else {
            $ok = false;
            $error = $res['error'];
        }

        if (class_exists('ORM')) {
            epon_set_config('epon_update_checked_at', (string) $now);
            if ($ok && $latest !== '') {
                epon_set_config('epon_latest_version', $latest);
            }
        }
        $config['epon_update_checked_at'] = (string) $now;
        if ($ok && $latest !== '') {
            $config['epon_latest_version'] = $latest;
        }
        $checkedAt = $now;
    }

    $available = $latest !== '' && version_compare($latest, EPON_MANAGER_VERSION, '>');
    return [
        'ok' => $ok,
        'error' => $error,
        'current' => EPON_MANAGER_VERSION,
        'latest' => $latest !== '' ? $latest : EPON_MANAGER_VERSION,
        'available' => $available,
        'checked_at' => $checkedAt > 0 ? date('Y-m-d H:i', $checkedAt) : 'Never',
        'url' => 'https://github.com/' . EPON_GITHUB_REPO . '/releases',
    ];
}

/**
 * Dedicated plugin CSRF token so POSTs are always protected on both Ultimate
 * and Legacy (even if global csrf_enabled is off, and unaffected by Legacy's
 * Csrf::generateAndStoreToken() rotating the token on every call).
 */
function epon_csrf_token(): string
{
    if (empty($_SESSION['epon_csrf'])) {
        $_SESSION['epon_csrf'] = bin2hex(random_bytes(16));
    }
    return (string) $_SESSION['epon_csrf'];
}

function epon_verify_csrf(string $token): bool
{
    return $token !== '' && isset($_SESSION['epon_csrf']) && hash_equals((string) $_SESSION['epon_csrf'], $token);
}

function epon_url(string $route, array $params = []): string
{
    $base = U . $route;
    if ($params === []) {
        return $base;
    }
    $sep = str_contains($base, '?') ? '&' : '?';
    return $base . $sep . http_build_query($params);
}

function epon_client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function epon_open_alerts_count(): int
{
    static $count = null;
    if ($count !== null) {
        return $count;
    }
    try {
        $count = (int) ORM::get_db()->query('SELECT COUNT(*) FROM tbl_epon_events WHERE resolved_at IS NULL')->fetchColumn();
    } catch (Throwable) {
        $count = 0;
    }
    return $count;
}
