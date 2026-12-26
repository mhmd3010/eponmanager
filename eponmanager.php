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

if (defined('EPON_MANAGER_VERSION')) {
    return;
}

define('EPON_MANAGER_VERSION', '1.8.4');
define('EPON_DB_VERSION', 3);
define('EPON_PER_PAGE', 10);
define('EPON_PLUGIN_DIR', __DIR__);
define('EPON_GITHUB_REPO', 'mhmd3010/eponmanager');
define('EPON_UPDATE_URL', 'https://raw.githubusercontent.com/' . EPON_GITHUB_REPO . '/master/eponmanager.php');


// ============================================================================
// Core (schema, RBAC, encryption, lock, audit, update check, CSRF, helpers)
// ============================================================================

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
            connected_devices_json TEXT NULL,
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

        "CREATE TABLE IF NOT EXISTS tbl_epon_port_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            olt_id INT UNSIGNED NOT NULL,
            port_name VARCHAR(32) NOT NULL,
            rx_bytes BIGINT UNSIGNED NULL,
            tx_bytes BIGINT UNSIGNED NULL,
            rx_bps BIGINT UNSIGNED NULL,
            tx_bps BIGINT UNSIGNED NULL,
            source VARCHAR(16) NOT NULL DEFAULT 'telnet',
            recorded_at DATETIME NOT NULL,
            KEY idx_epon_ph_olt_port_ts (olt_id, port_name, recorded_at),
            KEY idx_epon_ph_ts (recorded_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($ddl as $sql) {
        $pdo->exec($sql);
    }

    $hasConnectedDevices = $pdo->query("SHOW COLUMNS FROM tbl_epon_onus LIKE 'connected_devices_json'")->fetch();
    if ($hasConnectedDevices === false) {
        $pdo->exec('ALTER TABLE tbl_epon_onus ADD COLUMN connected_devices_json TEXT NULL AFTER connected_macs_norm');
    }

    $oltExtraCols = [
        'snmp_port' => "SMALLINT UNSIGNED NOT NULL DEFAULT 161",
        'snmp_version' => "VARCHAR(8) NULL",
        'snmp_community_enc' => "TEXT NULL",
        'snmp_v3_user' => "VARCHAR(100) NULL",
        'snmp_v3_auth_proto' => "VARCHAR(8) NULL",
        'snmp_v3_auth_pass_enc' => "TEXT NULL",
        'snmp_v3_priv_proto' => "VARCHAR(8) NULL",
        'snmp_v3_priv_pass_enc' => "TEXT NULL",
    ];
    foreach ($oltExtraCols as $col => $def) {
        $exists = $pdo->query("SHOW COLUMNS FROM tbl_epon_olts LIKE '{$col}'")->fetch();
        if ($exists === false) {
            $pdo->exec("ALTER TABLE tbl_epon_olts ADD COLUMN {$col} {$def}");
        }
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
    $lockName = 'epon_' . substr(sha1(EPON_PLUGIN_DIR), 0, 12) . '_olt_' . $oltId;
    $pdo = ORM::get_db();
    $timeout = $nonBlocking ? 0 : 15;
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, ?)');
    $stmt->execute([$lockName, $timeout]);
    $acquired = $stmt->fetchColumn();
    if ((int) $acquired !== 1) {
        if ($nonBlocking) {
            throw new EponLockBusyException("Sync already in progress for OLT #{$oltId}.");
        }
        throw new RuntimeException("Unable to acquire lock for OLT #{$oltId}.");
    }
    try {
        return $fn();
    } finally {
        try {
            $rel = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $rel->execute([$lockName]);
        } catch (Throwable) {
            // Connection close releases MySQL advisory locks automatically.
        }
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
        $msg = $err !== '' ? $err : ($code === 403 ? 'GitHub rate limit or access denied (HTTP 403)' : "HTTP {$code}");
        return ['ok' => false, 'body' => '', 'error' => $msg];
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
            if (preg_match("/define\(\s*'EPON_MANAGER_VERSION'\s*,\s*'([^']+)'\s*\)/", $res['body'], $m) === 1) {
                $latest = ltrim(trim($m[1]), 'vV');
            } else {
                $json = json_decode($res['body'], true);
                if (is_array($json) && isset($json[0]['name']) && is_string($json[0]['name'])) {
                    $latest = ltrim(trim($json[0]['name']), 'vV');
                } else {
                    $ok = false;
                    $error = 'Could not read remote version';
                }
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
        'url' => 'https://github.com/' . EPON_GITHUB_REPO . '/blob/master/CHANGELOG.md',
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

function epon_check_ports_alerts(PDO $pdo, int $oltId, string $oltName, array $ports, string $nowStr): void
{
    global $config;
    $rawMap = (string) ($config['epon_port_states'] ?? '');
    $allStates = $rawMap !== '' ? json_decode($rawMap, true) : [];
    if (!is_array($allStates)) {
        $allStates = [];
    }
    $oltKey = (string) $oltId;
    $prevStates = is_array($allStates[$oltKey] ?? null) ? $allStates[$oltKey] : [];
    $newStates = $prevStates;

    $rawDescs = (string) ($config['epon_port_descs'] ?? '');
    $allDescs = $rawDescs !== '' ? json_decode($rawDescs, true) : [];
    if (!is_array($allDescs)) {
        $allDescs = [];
    }
    $oltDescs = is_array($allDescs[$oltKey] ?? null) ? $allDescs[$oltKey] : [];

    $insStmt = $pdo->prepare(
        'INSERT INTO tbl_epon_events (ts, type, severity, olt_id, pon, onu_id, group_key, message)
         VALUES (?, ?, ?, ?, ?, NULL, ?, ?)'
    );
    $resStmt = $pdo->prepare('UPDATE tbl_epon_events SET resolved_at = ? WHERE group_key = ? AND resolved_at IS NULL');

    foreach ($ports as $p) {
        $port = (string) ($p['port'] ?? '');
        if ($port === '') {
            continue;
        }
        $curr = strtolower((string) ($p['state'] ?? '')) === 'up' ? 'up' : 'down';
        $prev = $prevStates[$port] ?? null;
        $newStates[$port] = $curr;
        if (isset($p['description']) && trim((string) $p['description']) !== '') {
            $oltDescs[$port] = trim((string) $p['description']);
        }

        $pon = isset($p['pon']) && is_numeric($p['pon']) ? (int) $p['pon'] : null;
        $key = "olt:{$oltId}:port:{$port}:down";

        // Only alert on a real up -> down or down -> up transition so unused/resolved ports stay silent.
        if ($prev === 'up' && $curr === 'down') {
            $msg = "Port {$port} is Down";
            $insStmt->execute([$nowStr, 'port_down', 'critical', $oltId, $pon, $key, $msg]);
            epon_notify_telegram("🔴 {$oltName}: {$msg}");
        } elseif ($prev === 'down' && $curr === 'up') {
            $msg = "Port {$port} is Up";
            $resStmt->execute([$nowStr, $key]);
            $insStmt->execute([$nowStr, 'port_up', 'info', $oltId, $pon, null, $msg]);
            epon_notify_telegram("🟢 {$oltName}: {$msg}");
        }
    }

    $allStates[$oltKey] = $newStates;
    $encoded = json_encode($allStates);
    if (is_string($encoded)) {
        epon_set_config('epon_port_states', $encoded);
        $config['epon_port_states'] = $encoded;
    }
    $allDescs[$oltKey] = $oltDescs;
    $encodedDescs = json_encode($allDescs);
    if (is_string($encodedDescs)) {
        epon_set_config('epon_port_descs', $encodedDescs);
        $config['epon_port_descs'] = $encodedDescs;
    }
}

function epon_notify_telegram(string $message): void
{
    global $config;
    $bot = trim((string) ($config['telegram_bot'] ?? ''));
    $chatId = trim((string) ($config['telegram_target_id'] ?? ''));
    if ($bot === '' || $chatId === '') {
        return;
    }
    try {
        if (class_exists('Message') && method_exists('Message', 'sendTelegram')) {
            Message::sendTelegram($message, $chatId);
            return;
        }
        // Fallback for standalone CLI --cron where Message class isn't loaded.
        $url = 'https://api.telegram.org/bot' . $bot . '/sendMessage?chat_id=' . urlencode($chatId) . '&text=' . urlencode($message);
        epon_fetch_url($url, 5);
    } catch (Throwable) {
        // Never fail sync because Telegram notification failed.
    }
}

function epon_toast_text(string $msg): string
{
    $clean = preg_replace('/[\r\n\t]+/', ' ', $msg) ?? $msg;
    $clean = preg_replace('/\s+/', ' ', trim($clean)) ?? trim($clean);
    return str_replace(["'", '\\'], ["\u{2019}", '/'], $clean);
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

function epon_format_vlan_change(?string $beforeJson, ?string $afterJson): string
{
    $fmt = static function ($v): string {
        if (!is_array($v)) {
            return '';
        }
        if (($v['mode'] ?? '') === 'transparent') {
            return 'transparent';
        }
        return isset($v['pvid']) && $v['pvid'] !== null ? (string) $v['pvid'] : '';
    };
    $from = $fmt(json_decode((string) $beforeJson, true));
    $to = $fmt(json_decode((string) $afterJson, true));
    if ($from !== '' && $to !== '') {
        return "{$from} → {$to}";
    }
    return $to;
}

/** @return ?array<string, mixed> */
function epon_load_onu_with_olt(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT o.*, l.name AS olt_name, l.host, l.port, l.transport, l.username, l.password_enc, l.enable_enc, l.model AS olt_model
         FROM tbl_epon_onus o
         JOIN tbl_epon_olts l ON l.id = o.olt_id
         WHERE o.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

function epon_require_user_json(): array
{
    if (function_exists('_admin')) {
        _admin();
    }
    $adminObj = class_exists('Admin') ? Admin::_info() : ($_SESSION['admin'] ?? null);
    $admin = (is_object($adminObj) && method_exists($adminObj, 'as_array'))
        ? $adminObj->as_array()
        : (is_array($adminObj) ? $adminObj : []);
    if (!epon_can_view($admin)) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Forbidden']);
        exit;
    }
    return $admin;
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
        $count = (int) ORM::get_db()->query("SELECT COUNT(*) FROM tbl_epon_events WHERE resolved_at IS NULL AND severity = 'critical'")->fetchColumn();
    } catch (Throwable) {
        $count = 0;
    }
    return $count;
}

// ============================================================================
// Transport (session reader, read-only allowlist, Telnet via fsockopen)
// ============================================================================

interface EponTransport
{
    public function exec(string $cmd): string;
    public function close(): void;
}

final class EponSessionReader
{
    public const PROMPT_REGEX = '/^[\w\-]+(\(config[^)]*\))?#\s*$/m';
    private const ASYNC_LOG_REGEX = '/^\d{4}\/\d{2}\/\d{2}\s+\d{2}:\d{2}:\d{2}\b/';
    private const PROMPT_LINE_REGEX = '/^[\w\-]+(\(config[^)]*\))?#\s*$/';

    public function hasPrompt(string $buffer): bool
    {
        return preg_match(self::PROMPT_REGEX, str_replace(["\r\n", "\r"], "\n", $buffer)) === 1;
    }

    /**
     * @param callable(): (?string) $readChunk
     */
    public function readUntilPrompt(callable $readChunk, float $timeoutSec = 15.0): string
    {
        $buffer = '';
        $deadline = microtime(true) + $timeoutSec;

        while (true) {
            $chunk = $readChunk();
            if ($chunk === null) {
                throw new RuntimeException('Connection closed before OLT prompt returned.');
            }
            if ($chunk !== '') {
                $buffer .= $chunk;
                if ($this->hasPrompt($buffer)) {
                    return $buffer;
                }
            }
            if (microtime(true) >= $deadline) {
                throw new RuntimeException('Timed out waiting for OLT prompt.');
            }
        }
    }

    public function cleanOutput(string $raw): string
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $raw));
        $kept = [];

        foreach ($lines as $line) {
            if (preg_match(self::ASYNC_LOG_REGEX, $line) === 1 || preg_match(self::PROMPT_LINE_REGEX, $line) === 1) {
                continue;
            }
            $kept[] = $line;
        }

        return trim(implode("\n", $kept), "\n");
    }
}

final class EponReadOnlyTransport implements EponTransport
{
    private const ALLOW_PATTERNS = [
        '/^terminal length 0$/',
        '/^configure terminal$/',
        '/^show version$/',
        '/^show sys running-time$/',
        '/^show sys mem$/',
        '/^show onu status all$/',
        '/^show onu basic-info all$/',
        '/^show onu opm-diag all$/',
        '/^show onu auth-info all$/',
        '/^show onu status [0-9a-f]{4}:[0-9a-f]{4}:[0-9a-f]{4}$/',
        '/^show pon basic-info$/',
        '/^show pon mac-address-table$/',
        '/^show vlan$/',
        '/^show vlan all$/',
        '/^show vlan (?:[1-9]\d{0,2}|[1-3]\d{3}|40[0-8]\d|409[0-4])$/',
        '/^show interface gigabitethernet 0\/[1-8]$/',
        '/^show interface epon 0\/[1-8]$/',
        '/^interface epon 0\/[1-4]$/',
        '/^show onu (?:[1-9]|[1-9]\d|1\d{2}|2[0-4]\d|25[0-5]) rtt$/',
        '/^show onu (?:[1-9]|[1-9]\d|1\d{2}|2[0-4]\d|25[0-5]) ctc opm_diag$/',
        '/^show onu (?:[1-9]|[1-9]\d|1\d{2}|2[0-4]\d|25[0-5]) ctc eth 1 vlan$/',
        '/^show onu (?:[1-9]|[1-9]\d|1\d{2}|2[0-4]\d|25[0-5]) mac-address-table$/',
        '/^exit$/',
    ];

    public function __construct(private readonly EponTransport $inner)
    {
    }

    public function exec(string $cmd): string
    {
        $normalized = trim($cmd);
        if (!$this->isAllowed($normalized)) {
            throw new InvalidArgumentException("Command not allowed in read-only path: {$cmd}");
        }
        return $this->inner->exec($normalized);
    }

    public function close(): void
    {
        $this->inner->close();
    }

    public function isAllowed(string $cmd): bool
    {
        foreach (self::ALLOW_PATTERNS as $pattern) {
            if (preg_match($pattern, $cmd) === 1) {
                return true;
            }
        }
        return false;
    }
}

final class EponTelnetTransport implements EponTransport
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $username,
        private readonly string $password,
        private readonly ?string $enablePassword = null,
        private readonly EponSessionReader $reader = new EponSessionReader(),
        private readonly float $timeoutSec = 15.0
    ) {
    }

    public function exec(string $cmd): string
    {
        $sock = $this->connect();
        stream_set_blocking($sock, false);
        while (!feof($sock) && fread($sock, 4096) !== '') {
            // Drain stale async bytes before issuing next command
        }
        stream_set_blocking($sock, true);

        fwrite($sock, $cmd . "\r\n");
        return $this->reader->readUntilPrompt(fn (): ?string => $this->readChunk($sock), $this->timeoutSec);
    }

    public function close(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }
        $this->socket = null;
    }

    public static function stripIac(string $data): string
    {
        $clean = (string) preg_replace('/\xFF\xFA.*?\xFF\xF0/s', '', $data);
        $clean = (string) preg_replace('/\xFF[\xFB-\xFE]./s', '', $clean);
        return str_replace("\x00", '', $clean);
    }

    /** @return resource */
    private function connect()
    {
        if (is_resource($this->socket)) {
            return $this->socket;
        }

        $errno = 0;
        $errstr = '';
        $sock = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeoutSec);
        if (!is_resource($sock)) {
            throw new RuntimeException("Telnet connection failed for {$this->host}:{$this->port}: {$errstr}");
        }

        stream_set_timeout($sock, 2);
        $this->waitFor($sock, '/(Username|User\s*Name|Login|User)\s*:\s*$/i');
        fwrite($sock, $this->username . "\r\n");

        $this->waitFor($sock, '/Password\s*:\s*$/i');
        fwrite($sock, $this->password . "\r\n");

        try {
            $afterLogin = $this->waitFor($sock, '/[>#]\s*$/');
        } catch (RuntimeException $e) {
            throw new RuntimeException('Login failed (check username/password): ' . $e->getMessage());
        }
        if (str_ends_with(trim($afterLogin), '>')) {
            fwrite($sock, "enable\r\n");
            $en = $this->waitFor($sock, '/(Password:|#)\s*$/i');
            if (stripos($en, 'Password:') !== false) {
                fwrite($sock, ($this->enablePassword ?? '') . "\r\n");
                try {
                    $this->waitFor($sock, '/#\s*$/');
                } catch (RuntimeException $e) {
                    throw new RuntimeException('Enable password failed (check Enable Password in OLT settings): ' . $e->getMessage());
                }
            }
        }

        $this->socket = $sock;
        return $this->socket;
    }

    /** @param resource $sock */
    private function readChunk($sock): ?string
    {
        if (feof($sock)) {
            return null;
        }
        $chunk = fread($sock, 4096);
        if ($chunk === false) {
            return null;
        }
        if (preg_match_all('/\xFF([\xFB-\xFE])(.)/s', $chunk, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as $m) {
                if ($m[1] === "\xFD") {
                    fwrite($sock, "\xFF\xFC" . $m[2]);
                } elseif ($m[1] === "\xFB") {
                    $reply = ($m[2] === "\x03" || $m[2] === "\x01") ? "\xFD" : "\xFE";
                    fwrite($sock, "\xFF" . $reply . $m[2]);
                }
            }
        }
        return self::stripIac($chunk);
    }

    private function formatSaw(string $buffer): string
    {
        return substr(epon_toast_text($buffer), -120);
    }

    /** @param resource $sock */
    private function waitFor($sock, string $regex): string
    {
        $buffer = '';
        $deadline = microtime(true) + $this->timeoutSec;
        while (microtime(true) < $deadline) {
            $chunk = $this->readChunk($sock);
            if ($chunk === null) {
                throw new RuntimeException('Telnet connection closed unexpectedly (saw: ' . $this->formatSaw($buffer) . ').');
            }
            $buffer .= $chunk;
            if (preg_match($regex, $buffer) === 1) {
                return $buffer;
            }
        }
        throw new RuntimeException("Timed out waiting for Telnet prompt ({$regex}; saw: " . $this->formatSaw($buffer) . ').');
    }
}

// ============================================================================
// Drivers & Parsers (VSOL / CTC EPON CLI)
// ============================================================================

final class EponVsolParser
{
    private const TYPE_SUFFIX_REGEX = '/((?:[1-8](?:GE|FE|POTS|CATV|WIFI)(?:\+[1-8](?:GE|FE|POTS|CATV|WIFI))*)|N\/A)$/';

    public function __construct(private readonly EponSessionReader $reader = new EponSessionReader())
    {
    }

    /** @return array{model: string, sw_version: string, hw_version: string, serial: string} */
    public function parseVersion(string $raw): array
    {
        $data = ['model' => '', 'sw_version' => '', 'hw_version' => '', 'serial' => ''];
        foreach ($this->lines($this->reader->cleanOutput($raw)) as $line) {
            if (preg_match('/^\s*(?:OLT\s+)?Serial(?:\s+Number)?\s*:\s*(.+)$/i', $line, $m) === 1) {
                $data['serial'] = trim($m[1]);
            } elseif (preg_match('/^\s*(?:OLT\s+)?(?:Device|Product|Equipment|Hardware)?\s*Model(?:\s+Name)?\s*:\s*(.+)$/i', $line, $m) === 1) {
                $data['model'] = trim($m[1]);
            } elseif (preg_match('/^\s*Hardware\s+Version\s*:\s*(.+)$/i', $line, $m) === 1) {
                $data['hw_version'] = trim($m[1]);
            } elseif (preg_match('/^\s*(?:Software|Firmware)\s+Version\s*:\s*(.+)$/i', $line, $m) === 1) {
                $data['sw_version'] = trim($m[1]);
            }
        }
        return $data;
    }

    /** @return array<string, array<string, mixed>> */
    public function parseStatusAll(string $raw): array
    {
        $lines = $this->lines($this->reader->cleanOutput($raw));
        $headerIdx = $this->findHeaderIndex($lines, 'ONU-ID', 'LastRegTime');
        $header = $lines[$headerIdx];

        $cols = [
            'status' => $this->colPos($header, 'Status'),
            'mac' => $this->colPos($header, 'MAC'),
            'dist' => $this->colPos($header, 'Distance'),
            'rtt' => $this->colPos($header, 'RTT'),
            'reg' => $this->colPos($header, 'LastRegTime'),
            'dereg' => $this->colPos($header, 'LastDeregTime'),
            'reason' => $this->colPos($header, 'LastDeregReason'),
            'alive' => $this->colPos($header, 'AliveTime'),
            'upgrade' => $this->colPos($header, 'Upgrade'),
        ];

        $rows = [];
        for ($i = $headerIdx + 1, $n = count($lines); $i < $n; $i++) {
            $line = $lines[$i];
            if (!str_starts_with($line, 'EPON')) {
                continue;
            }

            $key = trim($this->slice($line, 0, $cols['status']));
            ['pon' => $pon, 'onu_id' => $onuId] = $this->parseOnuId($key);
            $mac = strtolower(trim($this->slice($line, $cols['mac'], $cols['dist'])));

            $tail = trim(substr($line, $cols['reason']));
            if (preg_match('/^(.+?)\s+((?:\d+\s+)?\d+:\d{2}:\d{2})\s+\S+$/', $tail, $m) === 1) {
                $reason = $this->nullableField($m[1]);
                $aliveRaw = $m[2];
            } else {
                $reason = $this->nullableField($this->slice($line, $cols['reason'], $cols['alive']));
                $aliveRaw = trim($this->slice($line, $cols['alive'], $cols['upgrade']));
            }

            $rows[$key] = [
                'pon' => $pon,
                'onu_id' => $onuId,
                'status' => strtolower(trim($this->slice($line, $cols['status'], $cols['mac']))),
                'mac' => $mac,
                'mac_norm' => epon_normalize_mac($mac),
                'distance_m' => (int) trim($this->slice($line, $cols['dist'], $cols['rtt'])),
                'rtt_tq' => (int) trim($this->slice($line, $cols['rtt'], $cols['reg'])),
                'last_reg_at' => $this->nullableField($this->slice($line, $cols['reg'], $cols['dereg'])),
                'last_dereg_at' => $this->nullableField($this->slice($line, $cols['dereg'], $cols['reason'])),
                'last_dereg_reason' => $reason,
                'uptime_sec' => $this->parseAliveTime($aliveRaw),
            ];
        }

        return $rows;
    }

    /** @return array<string, array{vendor: ?string, model: ?string, hw_ver: ?string, sw_ver: ?string}> */
    public function parseBasicInfoAll(string $raw): array
    {
        $lines = $this->lines($this->reader->cleanOutput($raw));
        $headerIdx = $this->findHeaderIndex($lines, 'ONU-ID', 'VendorID');
        $header = $lines[$headerIdx];

        $cols = [
            'vendor' => $this->colPos($header, 'VendorID'),
            'model' => $this->colPos($header, 'Model'),
            'id' => $this->colPos($header, 'ID', $this->colPos($header, 'Model')),
            'hw' => $this->colPos($header, 'hwVer'),
        ];

        $rows = [];
        for ($i = $headerIdx + 1, $n = count($lines); $i < $n; $i++) {
            $line = $lines[$i];
            if (!str_starts_with($line, 'EPON')) {
                continue;
            }
            $key = trim($this->slice($line, 0, $cols['vendor']));
            $tail = trim(substr($line, $cols['hw']));
            $verParts = $tail === '' ? [] : (preg_split('/\s+/', $tail) ?: []);

            $rows[$key] = [
                'vendor' => $this->nullableField($this->slice($line, $cols['vendor'], $cols['model'])),
                'model' => $this->nullableField($this->slice($line, $cols['model'], $cols['id'])),
                'hw_ver' => isset($verParts[0]) && $verParts[0] !== '' ? $verParts[0] : null,
                'sw_ver' => isset($verParts[1]) && $verParts[1] !== '' ? $verParts[1] : null,
            ];
        }

        return $rows;
    }

    /** @return array<string, array{description: ?string, type: ?string}> */
    public function parseAuthInfoAll(string $raw): array
    {
        $lines = $this->lines($this->reader->cleanOutput($raw));
        $headerIdx = $this->findHeaderIndex($lines, 'ONU-ID', 'Description');
        $header = $lines[$headerIdx];
        $descStart = $this->colPos($header, 'Description');
        $authStart = $this->colPos($header, 'Authflag');

        $rows = [];
        for ($i = $headerIdx + 1, $n = count($lines); $i < $n; $i++) {
            $line = $lines[$i];
            if (!str_starts_with($line, 'EPON')) {
                continue;
            }
            $spacePos = strpos($line, ' ');
            $key = $spacePos === false ? trim($line) : substr($line, 0, $spacePos);
            [$desc, $type] = $this->splitDescriptionAndType(rtrim($this->slice($line, $descStart, $authStart)));
            $rows[$key] = ['description' => $desc, 'type' => $type];
        }

        return $rows;
    }

    /** @return array<string, list<string>> */
    /** @return array<string, list<array{mac: string, vlan: int}>> */
    public function parseMacAddressTableDetailed(string $raw): array
    {
        $map = [];
        foreach ($this->lines($this->reader->cleanOutput($raw)) as $line) {
            if (preg_match('/^\s*\d+\s+(\d+)\s+([0-9a-fA-F:]{17})\s+(EPON0\/\d+)\s+(\d+)\s+\d+/', $line, $m) !== 1) {
                continue;
            }
            $vlan = (int) $m[1];
            $mac = strtolower($m[2]);
            $key = $m[3] . ':' . (int) $m[4];
            if (!isset($map[$key])) {
                $map[$key] = [];
            }
            $exists = false;
            foreach ($map[$key] as $item) {
                if ($item['mac'] === $mac && $item['vlan'] === $vlan) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $map[$key][] = ['mac' => $mac, 'vlan' => $vlan];
            }
        }
        return $map;
    }

    /** @return array<string, list<string>> */
    public function parseMacAddressTable(string $raw): array
    {
        $map = [];
        foreach ($this->parseMacAddressTableDetailed($raw) as $key => $devices) {
            $macs = [];
            foreach ($devices as $dev) {
                if (!in_array($dev['mac'], $macs, true)) {
                    $macs[] = $dev['mac'];
                }
            }
            $map[$key] = $macs;
        }
        return $map;
    }

    /** @return array{mode: string, pvid: ?int, pri: ?int} */
    public function parseEthVlan(string $raw): array
    {
        foreach ($this->lines($this->reader->cleanOutput($raw)) as $line) {
            if (preg_match('/^\s*\d+\s+(Tag|Transparent)\s+(\S+)\s+(\S+)/i', $line, $m) === 1) {
                if (strtolower($m[1]) === 'transparent') {
                    return ['mode' => 'transparent', 'pvid' => null, 'pri' => null];
                }
                return [
                    'mode' => 'tag',
                    'pvid' => is_numeric($m[2]) ? (int) $m[2] : null,
                    'pri' => is_numeric($m[3]) ? (int) $m[3] : null,
                ];
            }
        }
        throw new RuntimeException('Unable to parse ONU VLAN output.');
    }

    public function parseRtt(string $raw): ?int
    {
        $cleaned = $this->reader->cleanOutput($raw);
        if (preg_match('/RTT\s*(?:\(TQ\))?\s*[:=]\s*(\d+)/i', $cleaned, $m) === 1) {
            return (int) $m[1];
        }
        if (preg_match('/^\s*\d+\s+(\d+)\s*$/m', $cleaned, $m) === 1) {
            return (int) $m[1];
        }
        return null;
    }

    /** @return array{temp_c: ?float, volt_v: ?float, bias_ma: ?float, tx_dbm: ?float, rx_dbm: ?float} */
    public function parseLiveOpmDiag(string $raw): array
    {
        $cleaned = $this->reader->cleanOutput($raw);
        $result = ['temp_c' => null, 'volt_v' => null, 'bias_ma' => null, 'tx_dbm' => null, 'rx_dbm' => null];
        $patterns = [
            'temp_c' => ['/Temperature[^:]*:\s*(-?\d+(?:\.\d+)?)/i'],
            'volt_v' => ['/Voltage[^:]*:\s*(-?\d+(?:\.\d+)?)/i'],
            'bias_ma' => ['/Bias[^:]*:\s*(-?\d+(?:\.\d+)?)/i'],
            'tx_dbm' => ['/TX\s*Power[^:\n]*:[^\n]*\((-?\d+(?:\.\d+)?)\s*dBm\)/i', '/TX\s*Power[^:\n]*:\s*(-?\d+(?:\.\d+)?)/i'],
            'rx_dbm' => ['/RX\s*Power[^:\n]*:[^\n]*\((-?\d+(?:\.\d+)?)\s*dBm\)/i', '/RX\s*Power[^:\n]*:\s*(-?\d+(?:\.\d+)?)/i'],
        ];
        foreach ($patterns as $field => $regexes) {
            foreach ($regexes as $regex) {
                if (preg_match($regex, $cleaned, $m) === 1) {
                    $result[$field] = (float) $m[1];
                    break;
                }
            }
        }
        return $result;
    }

    /** @return array{model: string, sw_version: string, hw_version: string, serial: string, uptime: string, mem_usage_pct: ?int, mem_total_mb: ?int, mem_used_mb: ?int} */
    public function parseSystemInfo(string $verRaw, string $timeRaw, string $memRaw): array
    {
        $ver = $this->parseVersion($verRaw);
        $timeClean = $this->reader->cleanOutput($timeRaw);
        $memClean = $this->reader->cleanOutput($memRaw);

        $parts = [];
        if (preg_match('/(\d+)\s*Day/i', $timeClean, $m) === 1 && (int) $m[1] > 0) {
            $parts[] = ((int) $m[1]) . 'd';
        }
        if (preg_match('/(\d+)\s*Hour/i', $timeClean, $m) === 1 && ((int) $m[1] > 0 || $parts !== [])) {
            $parts[] = ((int) $m[1]) . 'h';
        }
        if (preg_match('/(\d+)\s*Min/i', $timeClean, $m) === 1 && ((int) $m[1] > 0 || $parts !== [])) {
            $parts[] = ((int) $m[1]) . 'm';
        }

        $totalKb = preg_match('/MemTotal:\s*(\d+)\s*kB/i', $memClean, $m) === 1 ? (int) $m[1] : null;
        $freeKb = preg_match('/MemFree:\s*(\d+)\s*kB/i', $memClean, $m) === 1 ? (int) $m[1] : null;
        $pct = preg_match('/Current Memory Usage:\s*(\d+)%/i', $memClean, $m) === 1 ? (int) $m[1] : null;
        if ($pct === null && $totalKb !== null && $totalKb > 0 && $freeKb !== null) {
            $pct = (int) round((($totalKb - $freeKb) / $totalKb) * 100);
        }

        return [
            'model' => $ver['model'],
            'sw_version' => $ver['sw_version'],
            'hw_version' => $ver['hw_version'],
            'serial' => $ver['serial'],
            'uptime' => $parts !== [] ? implode(' ', $parts) : 'N/A',
            'mem_usage_pct' => $pct,
            'mem_total_mb' => $totalKb !== null ? (int) round($totalKb / 1024) : null,
            'mem_used_mb' => ($totalKb !== null && $freeKb !== null) ? (int) round(($totalKb - $freeKb) / 1024) : null,
        ];
    }

    /** @return array{pon: int, onu_id: int} */
    public function parseOnuId(string $token): array
    {
        if (preg_match('/^EPON0\/(\d+):(\d+)$/', trim($token), $m) !== 1) {
            throw new RuntimeException("Invalid ONU-ID token: {$token}");
        }
        return ['pon' => (int) $m[1], 'onu_id' => (int) $m[2]];
    }

    public function parseAliveTime(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === 'N/A') {
            return 0;
        }
        $days = 0;
        $timePart = $trimmed;
        if (preg_match('/^(\d+)\s+(\d+:\d{2}:\d{2})$/', $trimmed, $m) === 1) {
            $days = (int) $m[1];
            $timePart = $m[2];
        }
        if (preg_match('/^(\d+):(\d{2}):(\d{2})$/', $timePart, $m) !== 1) {
            throw new RuntimeException("Invalid AliveTime format: {$value}");
        }
        return ($days * 86400) + ((int) $m[1] * 3600) + ((int) $m[2] * 60) + (int) $m[3];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function splitDescriptionAndType(string $raw): array
    {
        if ($raw === '') {
            return [null, null];
        }
        if (preg_match('/^(.+?)\s+(N\/A|[1-8][A-Za-z0-9+]+)$/', $raw, $m) === 1) {
            return [$this->nullableField($m[1]), $this->nullableField($m[2])];
        }
        if (preg_match(self::TYPE_SUFFIX_REGEX, $raw, $m, PREG_OFFSET_CAPTURE) === 1) {
            return [$this->nullableField(substr($raw, 0, $m[1][1])), $this->nullableField($m[1][0])];
        }
        return [$this->nullableField($raw), null];
    }

    /** @return list<array{vlan_id: int, name: string, mode: string}> */
    public function parseVlanList(string $raw): array
    {
        $cleaned = $this->reader->cleanOutput($raw);
        $blocks = preg_split('/(?=^\s*VLAN ID\s*:)/mi', $cleaned);
        if ($blocks === false) {
            return [];
        }

        $result = [];
        foreach ($blocks as $block) {
            if (preg_match('/^\s*VLAN ID\s*:\s*(\d+)/mi', $block, $m) !== 1) {
                continue;
            }
            $vlanId = (int) $m[1];
            if ($vlanId <= 1) {
                continue;
            }

            $name = preg_match('/^\s*Name\s*:\s*(.*)$/mi', $block, $nm) === 1 ? trim($nm[1]) : '';
            $tagged = '';
            $untagged = '';
            $section = '';

            foreach ($this->lines($block) as $line) {
                if (preg_match('/^\s*Tagged Ports\s*:\s*(.*)$/i', $line, $tm) === 1) {
                    $section = 'tagged';
                    $tagged .= ' ' . $tm[1];
                } elseif (preg_match('/^\s*Untagged Ports\s*:\s*(.*)$/i', $line, $um) === 1) {
                    $section = 'untagged';
                    $untagged .= ' ' . $um[1];
                } elseif (str_contains($line, ':')) {
                    $section = '';
                } elseif ($section === 'tagged') {
                    $tagged .= ' ' . $line;
                } elseif ($section === 'untagged') {
                    $untagged .= ' ' . $line;
                }
            }

            $hasEponUntagged = stripos($untagged, 'epon0/') !== false;
            $hasEponTagged = stripos($tagged, 'epon0/') !== false;
            if (!$hasEponUntagged && !$hasEponTagged) {
                continue;
            }

            $result[] = [
                'vlan_id' => $vlanId,
                'name' => $name !== '' ? $name : "VLAN {$vlanId}",
                'mode' => $hasEponUntagged ? 'transparent' : 'tag',
            ];
        }

        return $result;
    }

    /** @return ?array<string, mixed> */
    public function parseInterfaceDetail(string $raw, string $port, string $type): ?array
    {
        $cleaned = $this->reader->cleanOutput($raw);
        if (preg_match('/current state\s*:\s*(\S+)/i', $cleaned, $stateMatch) !== 1) {
            return null;
        }

        $linkState = preg_match('/Current link state:[ \t]*(\S+)/i', $cleaned, $m) === 1 ? $m[1] : $stateMatch[1];
        $desc = preg_match('/^\s*Description:[ \t]*([^\r\n]*)/mi', $cleaned, $m) === 1 ? trim($m[1]) : '';
        $media = preg_match('/Port hardware type is[ \t]+([^\r\n]+)/i', $cleaned, $m) === 1 ? trim($m[1]) : '';
        $speed = preg_match('/Current link speed:[ \t]*([^,\r\n]+)/i', $cleaned, $m) === 1 ? trim($m[1]) : '';
        $duplex = preg_match('/Current link mode:[ \t]*(\S+)/i', $cleaned, $m) === 1 ? trim($m[1]) : '';
        $pvid = preg_match('/^\s*PVID:[ \t]*(\d+)/mi', $cleaned, $m) === 1 ? (int) $m[1] : null;
        $linkType = preg_match('/Port link-type:[ \t]*(\S+)/i', $cleaned, $m) === 1 ? trim($m[1]) : '';

        $untagged = [];
        if (preg_match('/^\s*Untagged VLAN ID\s*:\s*([0-9 ]+)/mi', $cleaned, $m) === 1) {
            preg_match_all('/\d+/', $m[1], $ids);
            $untagged = array_values(array_map('intval', $ids[0]));
        }

        $tagged = [];
        if (preg_match('/^\s*Tagged VLAN ID\s*:\s*([0-9 ]+)/mi', $cleaned, $m) === 1) {
            preg_match_all('/\d+/', $m[1], $ids);
            $tagged = array_values(array_map('intval', $ids[0]));
        }

        $rxBps = null;
        if (preg_match('/Last (?:60|300) seconds input:\s*\d+\s*packets\/sec\s+(\d+)\s*bytes\/sec/i', $cleaned, $m) === 1) {
            $rxBps = (int) $m[1];
        }
        $txBps = null;
        if (preg_match('/Last (?:60|300) seconds output:\s*\d+\s*packets\/sec\s+(\d+)\s*bytes\/sec/i', $cleaned, $m) === 1) {
            $txBps = (int) $m[1];
        }

        $rxBytes = preg_match('/Input\(total\):\s*\d+\s*packets,\s*(\d+)\s*bytes/i', $cleaned, $m) === 1 ? (int) $m[1] : null;
        $txBytes = preg_match('/Output\(total\):\s*\d+\s*packets,\s*(\d+)\s*bytes/i', $cleaned, $m) === 1 ? (int) $m[1] : null;
        $inErr = preg_match('/Input:\s*(\d+)\s*input errors/i', $cleaned, $m) === 1 ? (int) $m[1] : 0;
        $crcErr = preg_match('/(\d+)\s*CRC/i', $cleaned, $m) === 1 ? (int) $m[1] : 0;
        $outErr = preg_match('/Output:\s*(\d+)\s*output errors/i', $cleaned, $m) === 1 ? (int) $m[1] : 0;

        $pon = null;
        if ($type === 'pon' && preg_match('/\/(\d+)$/', $port, $pm) === 1) {
            $pon = (int) $pm[1];
        }

        return [
            'port' => $port,
            'type' => $type,
            'pon' => $pon,
            'state' => $stateMatch[1],
            'link_state' => $linkState,
            'description' => $desc,
            'media' => $media,
            'speed' => $speed,
            'duplex' => $duplex,
            'pvid' => $pvid,
            'link_type' => $linkType,
            'untagged_vlans' => $untagged,
            'tagged_vlans' => $tagged,
            'rx_bps' => $rxBps,
            'tx_bps' => $txBps,
            'rx_bytes' => $rxBytes,
            'tx_bytes' => $txBytes,
            'input_errors' => $inErr,
            'output_errors' => $outErr,
            'crc_errors' => $crcErr,
        ];
    }

    private function nullableField(string $value): ?string
    {
        $trimmed = trim($value);
        return ($trimmed === '' || $trimmed === 'N/A') ? null : $trimmed;
    }

    /** @return list<string> */
    private function lines(string $text): array
    {
        return $text === '' ? [] : explode("\n", $text);
    }

    /** @param list<string> $lines */
    private function findHeaderIndex(array $lines, string $firstCol, string $secondCol): int
    {
        foreach ($lines as $idx => $line) {
            if (str_contains($line, $firstCol) && str_contains($line, $secondCol)) {
                return $idx;
            }
        }
        throw new RuntimeException("Header containing '{$firstCol}' and '{$secondCol}' not found.");
    }

    private function colPos(string $header, string $needle, int $offset = 0): int
    {
        $pos = strpos($header, $needle, $offset);
        if ($pos === false) {
            throw new RuntimeException("Column '{$needle}' not found in header.");
        }
        return $pos;
    }

    private function slice(string $line, int $start, int $end): string
    {
        return $start >= strlen($line) ? '' : substr($line, $start, $end - $start);
    }
}

final class EponVsolDriver
{
    public function __construct(
        private readonly EponTransport $transport,
        private readonly EponVsolParser $parser = new EponVsolParser(),
        public readonly string $family = 'vsol_1601e'
    ) {
    }

    /** @return array{model: string, sw_version: string, hw_version: string, serial: string} */
    public function identify(): array
    {
        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        try {
            return $this->parser->parseVersion($this->transport->exec('show version'));
        } finally {
            $this->transport->exec('exit');
        }
    }

    /** @return list<array{vlan_id: int, name: string, mode: string}> */
    public function fetchVlans(): array
    {
        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        try {
            return $this->parser->parseVlanList($this->transport->exec('show vlan'));
        } finally {
            $this->transport->exec('exit');
        }
    }

    /** @return ?array<string, mixed> */
    public function fetchPort(string $port): ?array
    {
        if (preg_match('/^(epon|ge)0\/([1-8])$/i', $port, $m) !== 1) {
            throw new InvalidArgumentException("Invalid port: {$port}");
        }
        $kind = strtolower($m[1]);
        $num = (int) $m[2];
        $cmd = $kind === 'pon' || $kind === 'epon'
            ? sprintf('show interface epon 0/%d', $num)
            : sprintf('show interface gigabitethernet 0/%d', $num);
        $type = $kind === 'epon' ? 'pon' : 'uplink';

        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        try {
            $raw = $this->transport->exec($cmd);
            return $this->parser->parseInterfaceDetail($raw, "{$kind}0/{$num}", $type);
        } finally {
            try {
                $this->transport->exec('exit');
            } catch (Throwable) {
                // Ignore cleanup error.
            }
        }
    }

    /** @return list<array<string, mixed>> */
    public function fetchPorts(): array
    {
        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        $ports = [];
        try {
            $vlan1Raw = $this->transport->exec('show vlan 1');
            preg_match_all('/\bge0\/([1-8])\b/i', $vlan1Raw, $geMatches);
            preg_match_all('/\bepon0\/([1-8])\b/i', $vlan1Raw, $eponMatches);

            $geNums = $geMatches[1] !== [] ? array_values(array_unique(array_map('intval', $geMatches[1]))) : [1, 2, 3, 4];
            $eponNums = $eponMatches[1] !== [] ? array_values(array_unique(array_map('intval', $eponMatches[1]))) : [1, 2, 3, 4];
            sort($geNums);
            sort($eponNums);

            foreach ($eponNums as $i) {
                $raw = $this->transport->exec(sprintf('show interface epon 0/%d', $i));
                $parsed = $this->parser->parseInterfaceDetail($raw, sprintf('epon0/%d', $i), 'pon');
                if ($parsed !== null) {
                    $ports[] = $parsed;
                }
            }
            foreach ($geNums as $i) {
                $raw = $this->transport->exec(sprintf('show interface gigabitethernet 0/%d', $i));
                $parsed = $this->parser->parseInterfaceDetail($raw, sprintf('ge0/%d', $i), 'uplink');
                if ($parsed !== null) {
                    $ports[] = $parsed;
                }
            }
        } finally {
            try {
                $this->transport->exec('exit');
            } catch (Throwable) {
                // Ignore cleanup error.
            }
        }
        return $ports;
    }

    /** @return list<array<string, mixed>> */
    public function fetchSnapshot(): array
    {
        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        try {
            $status = $this->parser->parseStatusAll($this->transport->exec('show onu status all'));
            $basic = $this->parser->parseBasicInfoAll($this->transport->exec('show onu basic-info all'));
            $auth = $this->parser->parseAuthInfoAll($this->transport->exec('show onu auth-info all'));

            $ponsSeen = [];
            foreach ($status as $row) {
                $ponsSeen[$row['pon']] = true;
            }
            $macTable = [];
            foreach (array_keys($ponsSeen) as $pon) {
                if ($pon < 1 || $pon > 4) {
                    continue;
                }
                $this->transport->exec(sprintf('interface epon 0/%d', $pon));
                try {
                    foreach ($this->parser->parseMacAddressTableDetailed($this->transport->exec('show pon mac-address-table')) as $k => $devices) {
                        $macTable[$k] = $devices;
                    }
                } finally {
                    $this->transport->exec('exit');
                }
            }
        } finally {
            $this->transport->exec('exit');
        }

        $merged = [];
        foreach ($status as $key => $row) {
            $devices = $macTable[$key] ?? [];
            $conn = array_values(array_unique(array_column($devices, 'mac')));
            $merged[] = array_merge(
                $row,
                [
                    'connected_macs' => $conn !== [] ? implode(', ', $conn) : null,
                    'connected_macs_norm' => $conn !== [] ? implode(',', array_map('epon_normalize_mac', $conn)) : null,
                    'connected_devices_json' => $devices !== [] ? json_encode($devices) : null,
                ],
                $basic[$key] ?? ['vendor' => null, 'model' => null, 'hw_ver' => null, 'sw_ver' => null],
                ['temp_c' => null, 'volt_v' => null, 'bias_ma' => null, 'tx_dbm' => null, 'rx_dbm' => null],
                $auth[$key] ?? ['description' => null, 'type' => null]
            );
        }
        return $merged;
    }

    /** @return array{offline: bool, rtt_tq: ?int, opm_diag: array<string, ?float>, vlan: ?array{mode: string, pvid: ?int, pri: ?int}, connected_macs: list<string>, connected_devices: list<array{mac: string, vlan: int}>, status_row: ?array<string, mixed>} */
    public function fetchOnuLive(int $pon, int $onu): array
    {
        $this->assertPonAndOnu($pon, $onu);
        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        $safeExit = function (): void {
            try {
                $this->transport->exec('exit');
            } catch (Throwable) {
                // Ignore cleanup failure so the original error is never masked.
            }
        };

        $statusRow = null;
        $emptyLive = static fn (?array $row): array => [
            'offline' => true,
            'rtt_tq' => null,
            'opm_diag' => ['temp_c' => null, 'volt_v' => null, 'bias_ma' => null, 'tx_dbm' => null, 'rx_dbm' => null],
            'vlan' => null,
            'connected_macs' => [],
            'connected_devices' => [],
            'status_row' => $row,
        ];

        try {
            $statusAllRaw = $this->transport->exec('show onu status all');
            try {
                $statusMap = $this->parser->parseStatusAll($statusAllRaw);
                $statusRow = $statusMap[sprintf('EPON0/%d:%d', $pon, $onu)] ?? null;
            } catch (Throwable) {
                $statusRow = null;
            }

            if (is_array($statusRow) && ($statusRow['status'] ?? '') !== 'online') {
                return $emptyLive($statusRow);
            }

            $this->transport->exec(sprintf('interface epon 0/%d', $pon));
            try {
                $rttRaw = $this->transport->exec(sprintf('show onu %d rtt', $onu));
                $opmRaw = $this->transport->exec(sprintf('show onu %d ctc opm_diag', $onu));
                $vlanRaw = $this->transport->exec(sprintf('show onu %d ctc eth 1 vlan', $onu));
                $macRaw = $this->transport->exec(sprintf('show onu %d mac-address-table', $onu));
            } finally {
                $safeExit();
            }
        } finally {
            $safeExit();
        }

        try {
            $vlan = $this->parser->parseEthVlan($vlanRaw);
        } catch (RuntimeException) {
            return $emptyLive($statusRow);
        }

        $detailedMap = $this->parser->parseMacAddressTableDetailed($macRaw);
        $devices = $detailedMap[sprintf('EPON0/%d:%d', $pon, $onu)] ?? [];
        $macs = array_values(array_unique(array_column($devices, 'mac')));
        return [
            'offline' => false,
            'rtt_tq' => $this->parser->parseRtt($rttRaw),
            'opm_diag' => $this->parser->parseLiveOpmDiag($opmRaw),
            'vlan' => $vlan,
            'connected_macs' => $macs,
            'connected_devices' => $devices,
            'status_row' => $statusRow,
        ];
    }

    /** @return array{mode: string, pvid: ?int, pri: ?int} */
    public function readOnuVlan(int $pon, int $onu): array
    {
        $this->assertPonAndOnu($pon, $onu);
        $this->transport->exec('configure terminal');
        $this->transport->exec(sprintf('interface epon 0/%d', $pon));
        try {
            $raw = $this->transport->exec(sprintf('show onu %d ctc eth 1 vlan', $onu));
        } finally {
            $this->transport->exec('exit');
            $this->transport->exec('exit');
        }
        return $this->parser->parseEthVlan($raw);
    }

    /** @return array{commands: list<string>, raw_output: string} */
    public function setOnuVlan(int $pon, int $onu, string $mode, ?int $vlan, int $pri): array
    {
        $this->assertPonAndOnu($pon, $onu);
        if ($mode !== 'tag' && $mode !== 'transparent') {
            throw new InvalidArgumentException("Invalid VLAN mode: {$mode}");
        }
        if ($mode === 'tag' && ($vlan === null || $vlan < 1 || $vlan > 4094)) {
            throw new InvalidArgumentException('Tag mode requires a VLAN ID between 1 and 4094.');
        }
        if ($pri < 0 || $pri > 7) {
            throw new InvalidArgumentException('Priority must be between 0 and 7.');
        }

        $commands = ['configure terminal', sprintf('interface epon 0/%d', $pon)];
        if ($mode === 'tag') {
            $commands[] = sprintf('onu %d ctc eth 1 vlan mode tag', $onu);
            $commands[] = sprintf('onu %d ctc eth 1 vlan pvid %d pri %d', $onu, (int) $vlan, $pri);
        } else {
            $commands[] = sprintf('onu %d ctc eth 1 vlan mode transparent', $onu);
        }
        $commands[] = 'exit';
        $commands[] = 'exit';

        $raw = [];
        foreach ($commands as $cmd) {
            $raw[] = $this->transport->exec($cmd);
        }
        return ['commands' => $commands, 'raw_output' => implode("\n", $raw)];
    }

    /** @return array{commands: list<string>, raw_output: string} */
    public function setOnuDescription(int $pon, int $onu, string $description): array
    {
        if (preg_match('/^[A-Za-z0-9._@-]{1,32}$/', $description) !== 1) {
            throw new InvalidArgumentException('Description must be 1-32 chars (A-Za-z0-9._@-; no spaces).');
        }
        return $this->runOnuCommand($pon, $onu, sprintf('onu %d description %s', $onu, $description));
    }

    /** @return array{commands: list<string>, raw_output: string} */
    public function rebootOnu(int $pon, int $onu): array
    {
        return $this->runOnuCommand($pon, $onu, sprintf('onu %d ctc reset', $onu));
    }

    /** @return array{commands: list<string>, raw_output: string} */
    public function clearOnuMac(int $pon, int $onu): array
    {
        return $this->runOnuCommand($pon, $onu, sprintf('onu %d mac-address-table clean', $onu));
    }

    /** @return array<string, mixed> */
    public function fetchSystemInfo(): array
    {
        $this->transport->exec('terminal length 0');
        $this->transport->exec('configure terminal');
        try {
            $ver = $this->transport->exec('show version');
            $time = $this->transport->exec('show sys running-time');
            $mem = $this->transport->exec('show sys mem');
        } finally {
            $this->transport->exec('exit');
        }
        return $this->parser->parseSystemInfo($ver, $time, $mem);
    }

    public function saveConfig(): void
    {
        $this->transport->exec('write');
    }

    public function close(): void
    {
        $this->transport->close();
    }

    /** @return array{commands: list<string>, raw_output: string} */
    private function runOnuCommand(int $pon, int $onu, string $onuCmd): array
    {
        $this->assertPonAndOnu($pon, $onu);
        $commands = ['configure terminal', sprintf('interface epon 0/%d', $pon), $onuCmd, 'exit', 'exit'];
        $raw = [];
        foreach ($commands as $cmd) {
            $raw[] = $this->transport->exec($cmd);
        }
        return ['commands' => $commands, 'raw_output' => implode("\n", $raw)];
    }

    private function assertPonAndOnu(int $pon, int $onu): void
    {
        if ($pon < 1 || $pon > 4) {
            throw new InvalidArgumentException("PON must be 1..4, got {$pon}");
        }
        if ($onu < 1 || $onu > 255) {
            throw new InvalidArgumentException("ONU must be 1..255, got {$onu}");
        }
    }
}

function epon_extract_port_name(string $ifDescr): string
{
    $parts = preg_split('/\s+/', trim($ifDescr), 2);
    return strtoupper((string) ($parts[0] ?? ''));
}

function epon_is_physical_port(string $name): bool
{
    $n = trim($name);
    if ($n === '' || str_contains($n, ':') || preg_match('/^(vlan|lo|null|mgmt|aux)/i', $n) === 1) {
        return false;
    }
    return preg_match('/^(10GE|XGE|XG|GE|SFP|ETH|EPON|GPON|PON)\s*\d+(?:\/\d+)*$/i', $n) === 1;
}

function epon_format_source(string $source): string
{
    return strtoupper(str_replace('snmp_', 'SNMP ', $source));
}

function epon_calc_rate_bps(?int $prevBytes, ?int $currBytes, int $elapsedSec, bool $is32Bit = false): ?int
{
    if ($prevBytes === null || $currBytes === null || $elapsedSec <= 0 || $elapsedSec > 7200) {
        return null;
    }
    if ($currBytes >= $prevBytes) {
        $delta = $currBytes - $prevBytes;
    } elseif ($is32Bit && $prevBytes > 2147483648) {
        // Handle 32-bit counter wrap-around.
        $delta = (4294967296 - $prevBytes) + $currBytes;
    } else {
        // Counter reset / reboot.
        return null;
    }
    return (int) round(($delta * 8) / $elapsedSec);
}

/**
 * Pure-PHP SNMP client (zero extensions, zero Composer).
 * Supports SNMPv3 (USM: noAuthNoPriv, authNoPriv, authPriv with MD5/SHA1 + AES-128-CFB),
 * SNMPv2c, and SNMPv1 over UDP.
 */
final class EponSnmpClient
{
    private const OID_IF_DESCR = '1.3.6.1.2.1.2.2.1.2';
    private const OID_IF_IN_OCTETS = '1.3.6.1.2.1.2.2.1.10';
    private const OID_IF_OUT_OCTETS = '1.3.6.1.2.1.2.2.1.16';
    private const OID_IF_HC_IN_OCTETS = '1.3.6.1.2.1.31.1.1.1.6';
    private const OID_IF_HC_OUT_OCTETS = '1.3.6.1.2.1.31.1.1.1.10';

    private int $reqId = 1;
    private int $saltCounter = 1;
    private string $engineId = '';
    private int $engineBoots = 0;
    private int $engineTime = 0;

    /**
     * @param 'v1'|'v2c'|'v3' $version
     */
    public function __construct(
        private readonly string $host,
        private readonly int $port = 161,
        private readonly string $version = 'v2c',
        private readonly string $community = '',
        private readonly string $v3User = '',
        private readonly string $v3AuthProto = 'SHA',
        private readonly string $v3AuthPass = '',
        private readonly string $v3PrivProto = 'AES',
        private readonly string $v3PrivPass = '',
        private readonly int $timeoutSec = 2,
    ) {
        $this->reqId = random_int(1000, 0x3fffffff);
        $this->saltCounter = random_int(1, 0x7fffffff);
    }

    /** @return array<string, array{rx_bytes: ?int, tx_bytes: ?int, is_32bit: bool}> */
    public function fetchPhysicalPortCounters(): array
    {
        $names = $this->walk(self::OID_IF_DESCR);
        if ($names === []) {
            throw new RuntimeException('No ifDescr entries returned.');
        }

        $phys = [];
        foreach ($names as $oid => $val) {
            if (!is_string($val)) {
                continue;
            }
            $name = epon_extract_port_name($val);
            if (!epon_is_physical_port($name)) {
                continue;
            }
            $suffix = substr($oid, strlen(self::OID_IF_DESCR) + 1);
            if ($suffix !== '' && ctype_digit($suffix)) {
                $phys[$suffix] = $name;
            }
        }
        if ($phys === []) {
            return [];
        }

        $is32Bit = false;
        $inMap = $this->walk(self::OID_IF_HC_IN_OCTETS);
        $outMap = $this->walk(self::OID_IF_HC_OUT_OCTETS);
        $inBase = self::OID_IF_HC_IN_OCTETS;
        $outBase = self::OID_IF_HC_OUT_OCTETS;

        if ($inMap === [] || $outMap === []) {
            $is32Bit = true;
            $inBase = self::OID_IF_IN_OCTETS;
            $outBase = self::OID_IF_OUT_OCTETS;
            $inMap = $this->walk($inBase);
            $outMap = $this->walk($outBase);
        }

        $result = [];
        foreach ($phys as $idx => $portName) {
            $rx = $inMap[$inBase . '.' . $idx] ?? null;
            $tx = $outMap[$outBase . '.' . $idx] ?? null;
            $result[$portName] = [
                'rx_bytes' => is_int($rx) ? $rx : (is_string($rx) && ctype_digit($rx) ? (int) $rx : null),
                'tx_bytes' => is_int($tx) ? $tx : (is_string($tx) && ctype_digit($tx) ? (int) $tx : null),
                'is_32bit' => $is32Bit,
            ];
        }
        return $result;
    }

    /** @return array<string, mixed> */
    public function walk(string $baseOid, int $maxVars = 256): array
    {
        if ($this->version === 'v3' && $this->engineId === '') {
            $this->discoverEngine();
        }

        $prefix = $baseOid . '.';
        $currentOid = $baseOid;
        $out = [];
        for ($i = 0; $i < $maxVars; $i++) {
            $varbinds = $this->sendGetNext($currentOid);
            if ($varbinds === []) {
                break;
            }
            [$oid, $tag, $val] = $varbinds[0];
            if ($tag === 0x80 || $tag === 0x81 || $tag === 0x82) {
                break;
            }
            if (!str_starts_with($oid, $prefix)) {
                break;
            }
            $out[$oid] = $val;
            $currentOid = $oid;
        }
        return $out;
    }

    /** @return list<array{0: string, 1: int, 2: mixed}> */
    private function sendGetNext(string $oid): array
    {
        $pdu = self::berTlv(0xA1,
            self::berInt(++$this->reqId)
            . self::berInt(0)
            . self::berInt(0)
            . self::berSeq(self::berSeq(self::berOid($oid) . "\x05\x00"))
        );

        if ($this->version === 'v3') {
            $resp = $this->sendV3($pdu, true);
        } else {
            $ver = $this->version === 'v1' ? 0 : 1;
            $msg = self::berSeq(self::berInt($ver) . self::berOctet($this->community) . $pdu);
            $raw = $this->udpExchange($msg);
            $resp = self::parseV1V2Response($raw);
        }

        return $resp['varbinds'];
    }

    private function discoverEngine(): void
    {
        $emptyPdu = self::berTlv(0xA0,
            self::berInt(++$this->reqId)
            . self::berInt(0)
            . self::berInt(0)
            . self::berSeq('')
        );
        $msgId = random_int(1, 0x3fffffff);
        $header = self::berSeq(
            self::berInt($msgId)
            . self::berInt(65507)
            . self::berOctet("\x04") // reportable, noAuth, noPriv
            . self::berInt(3)        // USM
        );
        $secParams = self::berSeq(
            self::berOctet('')
            . self::berInt(0)
            . self::berInt(0)
            . self::berOctet('')
            . self::berOctet('')
            . self::berOctet('')
        );
        $scopedPdu = self::berSeq(self::berOctet('') . self::berOctet('') . $emptyPdu);
        $packet = self::berSeq(
            self::berInt(3)
            . $header
            . self::berOctet($secParams)
            . $scopedPdu
        );

        $raw = $this->udpExchange($packet);
        $parsed = $this->parseV3Response($raw, false);
        if ($parsed['engine_id'] === '') {
            throw new RuntimeException('SNMPv3 engine discovery failed.');
        }
        $this->engineId = $parsed['engine_id'];
        $this->engineBoots = $parsed['engine_boots'];
        $this->engineTime = $parsed['engine_time'];
    }

    /** @return array{engine_id: string, engine_boots: int, engine_time: int, varbinds: list<array{0: string, 1: int, 2: mixed}>} */
    private function sendV3(string $pdu, bool $allowRetry): array
    {
        $hasAuth = $this->v3AuthPass !== '';
        $privProto = strtoupper($this->v3PrivProto);
        $hasPriv = $hasAuth && in_array($privProto, ['AES', 'DES'], true) && $this->v3PrivPass !== '';
        $flags = ($hasAuth ? 1 : 0) | ($hasPriv ? 2 : 0) | 4; // reportable

        $algo = strtoupper($this->v3AuthProto) === 'MD5' ? 'md5' : 'sha1';
        $authKey = $hasAuth ? self::localizeKey($this->v3AuthPass, $this->engineId, $algo) : '';
        $privKey = $hasPriv ? substr(self::localizeKey($this->v3PrivPass, $this->engineId, $algo), 0, 16) : '';

        $scopedPdu = self::berSeq(
            self::berOctet($this->engineId)
            . self::berOctet('')
            . $pdu
        );

        $privParams = '';
        $msgData = $scopedPdu;
        if ($hasPriv) {
            if ($privProto === 'AES') {
                if (!in_array('aes-128-cfb', openssl_get_cipher_methods(true), true)) {
                    throw new RuntimeException('OpenSSL aes-128-cfb cipher is unavailable.');
                }
                $salt = pack('NN', 0, ++$this->saltCounter);
                $iv = pack('NN', $this->engineBoots, $this->engineTime) . $salt;
                $cipher = openssl_encrypt($scopedPdu, 'aes-128-cfb', $privKey, OPENSSL_RAW_DATA, $iv);
                if ($cipher === false) {
                    throw new RuntimeException('SNMPv3 AES encryption failed.');
                }
            } else {
                $desKey = substr($privKey, 0, 8);
                $preIv = substr($privKey, 8, 8);
                $salt = pack('NN', $this->engineBoots, ++$this->saltCounter);
                $iv = $preIv ^ $salt;
                $cipher = self::desCbc($scopedPdu, $desKey, $iv, false);
            }
            $privParams = $salt;
            $msgData = self::berOctet($cipher);
        }

        $msgId = random_int(1, 0x3fffffff);
        $header = self::berSeq(
            self::berInt($msgId)
            . self::berInt(65507)
            . self::berOctet(chr($flags))
            . self::berInt(3)
        );
        $authPlaceholder = $hasAuth ? str_repeat("\x00", 12) : '';
        $secParams = self::berSeq(
            self::berOctet($this->engineId)
            . self::berInt($this->engineBoots)
            . self::berInt($this->engineTime)
            . self::berOctet($this->v3User)
            . self::berOctet($authPlaceholder)
            . self::berOctet($privParams)
        );

        $packet = self::berSeq(
            self::berInt(3)
            . $header
            . self::berOctet($secParams)
            . $msgData
        );

        if ($hasAuth) {
            $pos = strpos($packet, $authPlaceholder);
            if ($pos === false) {
                throw new RuntimeException('SNMPv3 auth placeholder error.');
            }
            $mac = substr(hash_hmac($algo, $packet, $authKey, true), 0, 12);
            $packet = substr_replace($packet, $mac, $pos, 12);
        }

        $raw = $this->udpExchange($packet);
        $parsed = $this->parseV3Response($raw, $hasPriv, $privKey);

        if ($parsed['is_report'] && $allowRetry && $parsed['engine_id'] !== '') {
            $this->engineId = $parsed['engine_id'];
            $this->engineBoots = $parsed['engine_boots'];
            $this->engineTime = $parsed['engine_time'];
            return $this->sendV3($pdu, false);
        }
        return $parsed;
    }

    private function udpExchange(string $packet): string
    {
        $target = filter_var($this->host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
            ? "udp://[{$this->host}]:{$this->port}"
            : "udp://{$this->host}:{$this->port}";
        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client($target, $errno, $errstr, $this->timeoutSec);
        if (!is_resource($sock)) {
            throw new RuntimeException("SNMP socket error: {$errstr} ({$errno})");
        }
        stream_set_timeout($sock, $this->timeoutSec, 0);
        try {
            $written = @fwrite($sock, $packet);
            if ($written === false || $written === 0) {
                throw new RuntimeException('SNMP write failed.');
            }
            $resp = @fread($sock, 65535);
            if ($resp === false || $resp === '') {
                throw new RuntimeException('SNMP timeout.');
            }
            return $resp;
        } finally {
            fclose($sock);
        }
    }

    private static function localizeKey(string $password, string $engineId, string $algo): string
    {
        if ($password === '') {
            return '';
        }
        $pLen = strlen($password);
        $buf = '';
        $count = 0;
        while ($count < 1048576) {
            $chunk = str_repeat($password, (int) ceil(64 / $pLen));
            $chunk = substr($chunk, 0, min(64, 1048576 - $count));
            $buf .= $chunk;
            $count += strlen($chunk);
        }
        $ku = hash($algo, $buf, true);
        return hash($algo, $ku . $engineId . $ku, true);
    }

    /** @return array{varbinds: list<array{0: string, 1: int, 2: mixed}>} */
    private static function parseV1V2Response(string $raw): array
    {
        $off = 0;
        [, $msg] = self::berRead($raw, $off);
        $mOff = 0;
        self::berRead($msg, $mOff); // version
        self::berRead($msg, $mOff); // community
        [$pduTag, $pdu] = self::berRead($msg, $mOff);
        if ($pduTag !== 0xA2) {
            throw new RuntimeException('Unexpected SNMP PDU tag.');
        }
        return ['varbinds' => self::parsePduVarbinds($pdu)];
    }

    /** @return array{engine_id: string, engine_boots: int, engine_time: int, is_report: bool, varbinds: list<array{0: string, 1: int, 2: mixed}>} */
    private function parseV3Response(string $raw, bool $decrypt, string $privKey = ''): array
    {
        $off = 0;
        [, $msg] = self::berRead($raw, $off);
        $mOff = 0;
        self::berRead($msg, $mOff); // version (3)
        self::berRead($msg, $mOff); // globalData
        [, $secParamsRaw] = self::berRead($msg, $mOff);
        [$dataTag, $dataVal] = self::berRead($msg, $mOff);

        $sOff = 0;
        [, $secSeq] = self::berRead($secParamsRaw, $sOff);
        $spOff = 0;
        [, $engineId] = self::berRead($secSeq, $spOff);
        [, $bootsBin] = self::berRead($secSeq, $spOff);
        [, $timeBin] = self::berRead($secSeq, $spOff);
        self::berRead($secSeq, $spOff); // userName
        self::berRead($secSeq, $spOff); // authParams
        [, $privParams] = self::berRead($secSeq, $spOff);

        $boots = self::decodeInt($bootsBin);
        $time = self::decodeInt($timeBin);

        if ($decrypt && $dataTag === 0x04) {
            if (strlen($privParams) !== 8) {
                throw new RuntimeException('Invalid SNMPv3 priv params.');
            }
            if (strtoupper($this->v3PrivProto) === 'DES') {
                $desKey = substr($privKey, 0, 8);
                $preIv = substr($privKey, 8, 8);
                $iv = $preIv ^ $privParams;
                $plain = self::desCbc($dataVal, $desKey, $iv, true);
            } else {
                $iv = pack('NN', $boots, $time) . $privParams;
                $plain = openssl_decrypt($dataVal, 'aes-128-cfb', $privKey, OPENSSL_RAW_DATA, $iv);
                if ($plain === false) {
                    throw new RuntimeException('SNMPv3 AES decryption failed.');
                }
            }
            $pOff = 0;
            [, $dataVal] = self::berRead($plain, $pOff);
        }

        $dOff = 0;
        self::berRead($dataVal, $dOff); // contextEngineID
        self::berRead($dataVal, $dOff); // contextName
        [$pduTag, $pdu] = self::berRead($dataVal, $dOff);

        $varbinds = self::parsePduVarbinds($pdu);
        return [
            'engine_id' => $engineId,
            'engine_boots' => $boots,
            'engine_time' => $time,
            'is_report' => ($pduTag === 0xA8),
            'varbinds' => $varbinds,
        ];
    }

    /** @return list<array{0: string, 1: int, 2: mixed}> */
    private static function parsePduVarbinds(string $pdu): array
    {
        $off = 0;
        self::berRead($pdu, $off); // request-id
        [, $errStatusBin] = self::berRead($pdu, $off);
        self::berRead($pdu, $off); // error-index
        [, $vbList] = self::berRead($pdu, $off);
        $errStatus = self::decodeInt($errStatusBin);
        if ($errStatus !== 0 && $errStatus !== 2) {
            throw new RuntimeException("SNMP error status {$errStatus}");
        }

        $out = [];
        $vOff = 0;
        $vLen = strlen($vbList);
        while ($vOff < $vLen) {
            [, $vb] = self::berRead($vbList, $vOff);
            $bOff = 0;
            [, $oidBin] = self::berRead($vb, $bOff);
            [$valTag, $valBin] = self::berRead($vb, $bOff);
            $oid = self::decodeOid($oidBin);
            $val = match ($valTag) {
                0x02, 0x41, 0x42, 0x43, 0x46 => self::decodeInt($valBin),
                0x04 => $valBin,
                0x06 => self::decodeOid($valBin),
                default => null,
            };
            $out[] = [$oid, $valTag, $val];
        }
        return $out;
    }

    private static function berLen(int $len): string
    {
        if ($len < 128) {
            return chr($len);
        }
        $bytes = '';
        while ($len > 0) {
            $bytes = chr($len & 0xFF) . $bytes;
            $len >>= 8;
        }
        return chr(0x80 | strlen($bytes)) . $bytes;
    }

    private static function berTlv(int $tag, string $val): string
    {
        return chr($tag) . self::berLen(strlen($val)) . $val;
    }

    private static function berSeq(string $val): string
    {
        return self::berTlv(0x30, $val);
    }

    private static function berOctet(string $val): string
    {
        return self::berTlv(0x04, $val);
    }

    private static function berInt(int $val): string
    {
        if ($val === 0) {
            return "\x02\x01\x00";
        }
        $bytes = '';
        $tmp = $val;
        while ($tmp > 0) {
            $bytes = chr($tmp & 0xFF) . $bytes;
            $tmp >>= 8;
        }
        if ((ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00" . $bytes;
        }
        return self::berTlv(0x02, $bytes);
    }

    private static function berOid(string $oid): string
    {
        $parts = array_map('intval', explode('.', trim($oid, '.')));
        if (count($parts) < 2) {
            throw new InvalidArgumentException("Invalid OID: {$oid}");
        }
        $bin = chr($parts[0] * 40 + $parts[1]);
        for ($i = 2, $n = count($parts); $i < $n; $i++) {
            $v = $parts[$i];
            if ($v < 128) {
                $bin .= chr($v);
                continue;
            }
            $enc = chr($v & 0x7F);
            $v >>= 7;
            while ($v > 0) {
                $enc = chr(0x80 | ($v & 0x7F)) . $enc;
                $v >>= 7;
            }
            $bin .= $enc;
        }
        return self::berTlv(0x06, $bin);
    }

    /** @return array{0: int, 1: string} */
    private static function berRead(string $buf, int &$off): array
    {
        $lenBuf = strlen($buf);
        if ($off >= $lenBuf) {
            throw new RuntimeException('Truncated BER response.');
        }
        $tag = ord($buf[$off++]);
        $firstLen = ord($buf[$off++]);
        if (($firstLen & 0x80) === 0) {
            $len = $firstLen;
        } else {
            $numBytes = $firstLen & 0x7F;
            $len = 0;
            for ($i = 0; $i < $numBytes; $i++) {
                $len = ($len << 8) | ord($buf[$off++]);
            }
        }
        if ($off + $len > $lenBuf) {
            throw new RuntimeException('Malformed BER length.');
        }
        $val = substr($buf, $off, $len);
        $off += $len;
        return [$tag, $val];
    }

    private static function decodeInt(string $bin): int
    {
        $val = 0;
        $n = strlen($bin);
        for ($i = 0; $i < $n; $i++) {
            $val = ($val << 8) | ord($bin[$i]);
        }
        return $val;
    }

    private static function desCbc(string $data, string $key8, string $iv8, bool $decrypt): string
    {
        if (!$decrypt && (strlen($data) % 8) !== 0) {
            $data .= str_repeat("\x00", 8 - (strlen($data) % 8));
        }
        if (in_array('des-cbc', openssl_get_cipher_methods(true), true)) {
            $res = $decrypt
                ? openssl_decrypt($data, 'des-cbc', $key8, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv8)
                : openssl_encrypt($data, 'des-cbc', $key8, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv8);
            if ($res !== false) {
                return $res;
            }
        }
        $subkeys = self::desSubkeys($key8);
        $out = '';
        $prev = $iv8;
        for ($i = 0, $n = strlen($data); $i < $n; $i += 8) {
            $blk = substr($data, $i, 8);
            if ($decrypt) {
                $out .= self::desBlock($blk, $subkeys, true) ^ $prev;
                $prev = $blk;
            } else {
                $enc = self::desBlock($blk ^ $prev, $subkeys, false);
                $out .= $enc;
                $prev = $enc;
            }
        }
        return $out;
    }

    private static function desPermute(string $bits, array $table): string
    {
        $out = '';
        foreach ($table as $pos) {
            $out .= $bits[$pos - 1];
        }
        return $out;
    }

    private static function desBits(string $bytes): string
    {
        $out = '';
        for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
            $out .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
        }
        return $out;
    }

    private static function desBytes(string $bits): string
    {
        $out = '';
        for ($i = 0, $n = strlen($bits); $i < $n; $i += 8) {
            $out .= chr((int) bindec(substr($bits, $i, 8)));
        }
        return $out;
    }

    /** @return list<string> */
    private static function desSubkeys(string $key8): array
    {
        static $pc1 = [
            57,49,41,33,25,17,9,1,58,50,42,34,26,18,10,2,59,51,43,35,27,19,11,3,60,52,44,36,
            63,55,47,39,31,23,15,7,62,54,46,38,30,22,14,6,61,53,45,37,29,21,13,5,28,20,12,4,
        ];
        static $pc2 = [
            14,17,11,24,1,5,3,28,15,6,21,10,23,19,12,4,26,8,16,7,27,20,13,2,
            41,52,31,37,47,55,30,40,51,45,33,48,44,49,39,56,34,53,46,42,50,36,29,32,
        ];
        static $shifts = [1,1,2,2,2,2,2,2,1,2,2,2,2,2,2,1];
        $k56 = self::desPermute(self::desBits($key8), $pc1);
        $c = substr($k56, 0, 28);
        $d = substr($k56, 28, 28);
        $keys = [];
        foreach ($shifts as $s) {
            $c = substr($c, $s) . substr($c, 0, $s);
            $d = substr($d, $s) . substr($d, 0, $s);
            $keys[] = self::desPermute($c . $d, $pc2);
        }
        return $keys;
    }

    /** @param list<string> $subkeys */
    private static function desBlock(string $block8, array $subkeys, bool $decrypt): string
    {
        static $ip = [
            58,50,42,34,26,18,10,2,60,52,44,36,28,20,12,4,62,54,46,38,30,22,14,6,64,56,48,40,32,24,16,8,
            57,49,41,33,25,17,9,1,59,51,43,35,27,19,11,3,61,53,45,37,29,21,13,5,63,55,47,39,31,23,15,7,
        ];
        static $fp = [
            40,8,48,16,56,24,64,32,39,7,47,15,55,23,63,31,38,6,46,14,54,22,62,30,37,5,45,13,53,21,61,29,
            36,4,44,12,52,20,60,28,35,3,43,11,51,19,59,27,34,2,42,10,50,18,58,26,33,1,41,9,49,17,57,25,
        ];
        static $e = [
            32,1,2,3,4,5,4,5,6,7,8,9,8,9,10,11,12,13,12,13,14,15,16,17,
            16,17,18,19,20,21,20,21,22,23,24,25,24,25,26,27,28,29,28,29,30,31,32,1,
        ];
        static $p = [
            16,7,20,21,29,12,28,17,1,15,23,26,5,18,31,10,2,8,24,14,32,27,3,9,19,13,30,6,22,11,4,25,
        ];
        static $sbox = [
            [14,4,13,1,2,15,11,8,3,10,6,12,5,9,0,7,0,15,7,4,14,2,13,1,10,6,12,11,9,5,3,8,4,1,14,8,13,6,2,11,15,12,9,7,3,10,5,0,15,12,8,2,4,9,1,7,5,11,3,14,10,0,6,13],
            [15,1,8,14,6,11,3,4,9,7,2,13,12,0,5,10,3,13,4,7,15,2,8,14,12,0,1,10,6,9,11,5,0,14,7,11,10,4,13,1,5,8,12,6,9,3,2,15,13,8,10,1,3,15,4,2,11,6,7,12,0,5,14,9],
            [10,0,9,14,6,3,15,5,1,13,12,7,11,4,2,8,13,7,0,9,3,4,6,10,2,8,5,14,12,11,15,1,13,6,4,9,8,15,3,0,11,1,2,12,5,10,14,7,1,10,13,0,6,9,8,7,4,15,14,3,11,5,2,12],
            [7,13,14,3,0,6,9,10,1,2,8,5,11,12,4,15,13,8,11,5,6,15,0,3,4,7,2,12,1,10,14,9,10,6,9,0,12,11,7,13,15,1,3,14,5,2,8,4,3,15,0,6,10,1,13,8,9,4,5,11,12,7,2,14],
            [2,12,4,1,7,10,11,6,8,5,3,15,13,0,14,9,14,11,2,12,4,7,13,1,5,0,15,10,3,9,8,6,4,2,1,11,10,13,7,8,15,9,12,5,6,3,0,14,11,8,12,7,1,14,2,13,6,15,0,9,10,4,5,3],
            [12,1,10,15,9,2,6,8,0,13,3,4,14,7,5,11,10,15,4,2,7,12,9,5,6,1,13,14,0,11,3,8,9,14,15,5,2,8,12,3,7,0,4,10,1,13,11,6,4,3,2,12,9,5,15,10,11,14,1,7,6,0,8,13],
            [4,11,2,14,15,0,8,13,3,12,9,7,5,10,6,1,13,0,11,7,4,9,1,10,14,3,5,12,2,15,8,6,1,4,11,13,12,3,7,14,10,15,6,8,0,5,9,2,6,11,13,8,1,4,10,7,9,5,0,15,14,2,3,12],
            [13,2,8,4,6,15,11,1,10,9,3,14,5,0,12,7,1,15,13,8,10,3,7,4,12,5,6,11,0,14,9,2,7,11,4,1,9,12,14,2,0,6,10,13,15,3,5,8,2,1,14,7,4,10,8,13,15,12,9,0,3,5,6,11],
        ];
        $bits = self::desPermute(self::desBits($block8), $ip);
        $l = substr($bits, 0, 32);
        $r = substr($bits, 32, 32);
        $keys = $decrypt ? array_reverse($subkeys) : $subkeys;
        foreach ($keys as $k) {
            $er = self::desPermute($r, $e);
            $sOut = '';
            for ($i = 0; $i < 8; $i++) {
                $b = '';
                for ($j = 0; $j < 6; $j++) {
                    $b .= ($er[$i * 6 + $j] === $k[$i * 6 + $j]) ? '0' : '1';
                }
                $row = ((int) $b[0] << 1) | (int) $b[5];
                $col = (int) bindec(substr($b, 1, 4));
                $sOut .= str_pad(decbin($sbox[$i][$row * 16 + $col]), 4, '0', STR_PAD_LEFT);
            }
            $f = self::desPermute($sOut, $p);
            $newR = '';
            for ($i = 0; $i < 32; $i++) {
                $newR .= ($l[$i] === $f[$i]) ? '0' : '1';
            }
            $l = $r;
            $r = $newR;
        }
        return self::desBytes(self::desPermute($r . $l, $fp));
    }

    private static function decodeOid(string $bin): string
    {
        if ($bin === '') {
            return '';
        }
        $first = ord($bin[0]);
        $parts = [(int) floor($first / 40), $first % 40];
        $val = 0;
        for ($i = 1, $n = strlen($bin); $i < $n; $i++) {
            $b = ord($bin[$i]);
            $val = ($val << 7) | ($b & 0x7F);
            if (($b & 0x80) === 0) {
                $parts[] = $val;
                $val = 0;
            }
        }
        return implode('.', $parts);
    }
}

function epon_snmp_for_olt(array $olt, string $version): EponSnmpClient
{
    $host = (string) $olt['host'];
    $port = max(1, min(65535, (int) ($olt['snmp_port'] ?? 161)));
    $community = !empty($olt['snmp_community_enc']) ? epon_decrypt((string) $olt['snmp_community_enc']) : '';
    $v3User = trim((string) ($olt['snmp_v3_user'] ?? ''));
    $v3AuthProto = strtoupper((string) ($olt['snmp_v3_auth_proto'] ?? 'SHA'));
    $v3AuthPass = !empty($olt['snmp_v3_auth_pass_enc']) ? epon_decrypt((string) $olt['snmp_v3_auth_pass_enc']) : '';
    $v3PrivProto = strtoupper((string) ($olt['snmp_v3_priv_proto'] ?? 'AES'));
    $v3PrivPass = !empty($olt['snmp_v3_priv_pass_enc']) ? epon_decrypt((string) $olt['snmp_v3_priv_pass_enc']) : '';

    return new EponSnmpClient(
        $host,
        $port,
        $version,
        $community,
        $v3User,
        $v3AuthProto,
        $v3AuthPass,
        $v3PrivProto,
        $v3PrivPass
    );
}

/** @return array{ok: bool, source: string, count: int, error: ?string} */
function epon_poll_port_history(PDO $pdo, array $olt, string $now): array
{
    $oltId = (int) $olt['id'];
    $counters = [];
    $source = 'telnet';
    $lastErr = null;

    // 1. Try SNMPv3 if user is configured.
    $tryVersions = [];
    if (trim((string) ($olt['snmp_v3_user'] ?? '')) !== '') {
        $tryVersions[] = 'v3';
    }
    if (!empty($olt['snmp_community_enc'])) {
        $cached = (string) ($olt['snmp_version'] ?? '');
        if ($cached === 'v1') {
            $tryVersions[] = 'v1';
            $tryVersions[] = 'v2c';
        } else {
            $tryVersions[] = 'v2c';
            $tryVersions[] = 'v1';
        }
    }

    foreach ($tryVersions as $ver) {
        try {
            $client = epon_snmp_for_olt($olt, $ver);
            $data = $client->fetchPhysicalPortCounters();
            if ($data !== []) {
                $counters = $data;
                $source = 'snmp_' . $ver;
                if (($olt['snmp_version'] ?? null) !== $ver) {
                    $pdo->prepare('UPDATE tbl_epon_olts SET snmp_version = ? WHERE id = ?')->execute([$ver, $oltId]);
                }
                break;
            }
        } catch (Throwable $e) {
            $lastErr = "SNMP {$ver}: " . $e->getMessage();
        }
    }

    // 2. Fallback to Telnet fetchPorts() if SNMP is unconfigured or failed.
    $telnetRates = [];
    if ($counters === []) {
        try {
            $rawPorts = epon_with_lock($oltId, static function () use ($olt): array {
                $driver = epon_driver_for_olt($olt, true);
                try {
                    return $driver->fetchPorts();
                } finally {
                    $driver->close();
                }
            });
            foreach ($rawPorts as $p) {
                $pName = strtoupper(trim((string) ($p['name'] ?? '')));
                if ($pName === '' || !epon_is_physical_port($pName)) {
                    continue;
                }
                $counters[$pName] = [
                    'rx_bytes' => isset($p['rx_bytes']) && is_numeric($p['rx_bytes']) ? (int) $p['rx_bytes'] : null,
                    'tx_bytes' => isset($p['tx_bytes']) && is_numeric($p['tx_bytes']) ? (int) $p['tx_bytes'] : null,
                    'is_32bit' => false,
                ];
                $telnetRates[$pName] = [
                    'rx_bps' => isset($p['rx_bps']) && is_numeric($p['rx_bps']) ? (int) $p['rx_bps'] : null,
                    'tx_bps' => isset($p['tx_bps']) && is_numeric($p['tx_bps']) ? (int) $p['tx_bps'] : null,
                ];
            }
            $source = 'telnet';
        } catch (Throwable $e) {
            $err = $lastErr !== null ? $lastErr . '; Telnet: ' . $e->getMessage() : $e->getMessage();
            return ['ok' => false, 'source' => 'none', 'count' => 0, 'error' => $err];
        }
    }

    if ($counters === []) {
        return ['ok' => false, 'source' => $source, 'count' => 0, 'error' => $lastErr ?? 'No physical ports returned.'];
    }

    $nowTs = strtotime($now) ?: time();
    $prevStmt = $pdo->prepare(
        'SELECT rx_bytes, tx_bytes, recorded_at FROM tbl_epon_port_history
         WHERE olt_id = ? AND port_name = ? ORDER BY recorded_at DESC, id DESC LIMIT 1'
    );
    $insStmt = $pdo->prepare(
        'INSERT INTO tbl_epon_port_history (olt_id, port_name, rx_bytes, tx_bytes, rx_bps, tx_bps, source, recorded_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $saved = 0;
    foreach ($counters as $portName => $c) {
        $rxBytes = $c['rx_bytes'];
        $txBytes = $c['tx_bytes'];
        $rxBps = $telnetRates[$portName]['rx_bps'] ?? null;
        $txBps = $telnetRates[$portName]['tx_bps'] ?? null;

        if ($rxBps === null || $txBps === null) {
            $prevStmt->execute([$oltId, $portName]);
            $prev = $prevStmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($prev)) {
                $elapsed = $nowTs - (strtotime((string) $prev['recorded_at']) ?: $nowTs);
                if ($rxBps === null) {
                    $rxBps = epon_calc_rate_bps(
                        $prev['rx_bytes'] !== null ? (int) $prev['rx_bytes'] : null,
                        $rxBytes,
                        $elapsed,
                        (bool) $c['is_32bit']
                    );
                }
                if ($txBps === null) {
                    $txBps = epon_calc_rate_bps(
                        $prev['tx_bytes'] !== null ? (int) $prev['tx_bytes'] : null,
                        $txBytes,
                        $elapsed,
                        (bool) $c['is_32bit']
                    );
                }
            }
        }

        $insStmt->execute([$oltId, $portName, $rxBytes, $txBytes, $rxBps, $txBps, $source, $now]);
        $saved++;
    }

    return ['ok' => true, 'source' => $source, 'count' => $saved, 'error' => null];
}

function epon_driver_for_olt(array $olt, bool $readOnly = true): EponVsolDriver
{
    $base = new EponTelnetTransport(
        (string) $olt['host'],
        (int) ($olt['port'] ?? 23),
        (string) $olt['username'],
        epon_decrypt((string) $olt['password_enc']),
        isset($olt['enable_enc']) && $olt['enable_enc'] !== '' ? epon_decrypt((string) $olt['enable_enc']) : null
    );

    $transport = $readOnly ? new EponReadOnlyTransport($base) : $base;
    $model = strtoupper((string) ($olt['model'] ?? ''));
    $family = (str_contains($model, '1600D') || str_contains($model, 'EPON-OLT')) ? 'vsol_1600d' : 'vsol_1601e';

    return new EponVsolDriver($transport, new EponVsolParser(), $family);
}

// ============================================================================
// Engine (Alerts, Sync Worker, ONU Actions)
// ============================================================================

final class EponAlertsEngine
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function evaluateAfterSync(int $oltId, bool $syncOk, ?DateTimeImmutable $now = null): void
    {
        $ts = $now ?? new DateTimeImmutable();
        $nowStr = $ts->format('Y-m-d H:i:s');

        $this->evaluateReachability($oltId, $syncOk, $nowStr);
        if (!$syncOk) {
            return;
        }

        $onus = $this->loadActiveOnus($oltId);
        $suppressed = $this->evaluatePonOutages($oltId, $onus, $nowStr);

        foreach ($onus as $onu) {
            $dbId = (int) $onu['id'];
            $pon = (int) $onu['pon'];
            $onuNum = (int) $onu['onu_id'];
            $status = (string) $onu['status'];
            $rx = $onu['rx_dbm'] === null ? null : (float) $onu['rx_dbm'];
            $color = epon_signal_color($rx);

            $offStreak = (int) ($onu['offline_streak'] ?? 0);
            $rxRedStreak = (int) ($onu['rx_red_streak'] ?? 0);
            $rxOkStreak = (int) ($onu['rx_ok_streak'] ?? 0);

            if ($status === 'offline') {
                $offStreak++;
                if ($offStreak === 2 && !isset($suppressed[$dbId])) {
                    $this->openOnce(
                        $nowStr, 'onu_offline', 'warning', $oltId, $pon, $onuNum,
                        "olt:{$oltId}:onu:{$pon}:{$onuNum}:offline",
                        sprintf('PON %d ONU %d (%s) offline', $pon, $onuNum, (string) $onu['mac'])
                    );
                }
            } else {
                if ($offStreak >= 2) {
                    $this->resolveGroup($nowStr, "olt:{$oltId}:onu:{$pon}:{$onuNum}:offline");
                    $this->createEvent(
                        $nowStr, 'onu_online', 'info', $oltId, $pon, $onuNum, null,
                        sprintf('PON %d ONU %d (%s) back online', $pon, $onuNum, (string) $onu['mac'])
                    );
                }
                $offStreak = 0;
            }

            if ($status === 'online' && $color === 'red') {
                $rxRedStreak++;
                $rxOkStreak = 0;
                if ($rxRedStreak === 2) {
                    $this->openOnce(
                        $nowStr, 'rx_red', 'warning', $oltId, $pon, $onuNum,
                        "olt:{$oltId}:onu:{$pon}:{$onuNum}:rx_red",
                        sprintf('PON %d ONU %d Rx power red (%.2f dBm)', $pon, $onuNum, (float) $rx)
                    );
                }
            } elseif ($status === 'online') {
                $rxRedStreak = 0;
                $rxOkStreak++;
                $rxKey = "olt:{$oltId}:onu:{$pon}:{$onuNum}:rx_red";
                if ($rxOkStreak >= 2 && $this->hasOpenGroup($rxKey)) {
                    $this->resolveGroup($nowStr, $rxKey);
                    $this->createEvent(
                        $nowStr, 'rx_recovered', 'info', $oltId, $pon, $onuNum, null,
                        sprintf('PON %d ONU %d Rx power recovered (%.2f dBm)', $pon, $onuNum, (float) ($rx ?? 0.0))
                    );
                }
            } else {
                $rxRedStreak = 0;
                $rxOkStreak = 0;
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO tbl_epon_onu_alert_state (onu_id, offline_streak, rx_red_streak, rx_ok_streak)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE offline_streak = VALUES(offline_streak),
                                         rx_red_streak = VALUES(rx_red_streak),
                                         rx_ok_streak = VALUES(rx_ok_streak)'
            );
            $stmt->execute([$dbId, $offStreak, $rxRedStreak, $rxOkStreak]);
        }
    }

    /** @param list<array<string, mixed>> $onus @return array<int, true> */
    private function evaluatePonOutages(int $oltId, array $onus, string $nowStr): array
    {
        $byPon = [];
        foreach ($onus as $onu) {
            $byPon[(int) $onu['pon']][] = $onu;
        }

        $suppressed = [];
        foreach ($byPon as $pon => $ponOnus) {
            $threshold = max(5, (int) ceil(count($ponOnus) * 0.30));
            $deregList = [];
            foreach ($ponOnus as $onu) {
                if ($onu['status'] === 'offline' && is_string($onu['last_dereg_at']) && $onu['last_dereg_at'] !== '') {
                    $t = strtotime($onu['last_dereg_at']);
                    if ($t !== false) {
                        $deregList[] = ['onu' => $onu, 'ts' => $t];
                    }
                }
            }
            if (count($deregList) < $threshold) {
                continue;
            }

            usort($deregList, static fn (array $a, array $b): int => $a['ts'] <=> $b['ts']);
            $best = [];
            $n = count($deregList);
            for ($i = 0; $i < $n; $i++) {
                $cluster = [];
                $start = $deregList[$i]['ts'];
                for ($j = $i; $j < $n && ($deregList[$j]['ts'] - $start) <= 180; $j++) {
                    $cluster[] = $deregList[$j];
                }
                if (count($cluster) > count($best)) {
                    $best = $cluster;
                }
            }
            if (count($best) < $threshold) {
                continue;
            }

            $earliest = $best[0]['ts'];
            $reasons = [];
            foreach ($best as $item) {
                $suppressed[(int) $item['onu']['id']] = true;
                $r = (string) ($item['onu']['last_dereg_reason'] ?? 'Unknown');
                $reasons[$r] = ($reasons[$r] ?? 0) + 1;
            }
            arsort($reasons);
            $parts = [];
            foreach ($reasons as $r => $cnt) {
                $parts[] = "{$r}: {$cnt}";
            }

            $this->openOnce(
                $nowStr, 'pon_outage', 'critical', $oltId, $pon, null,
                "olt:{$oltId}:pon:{$pon}:outage:" . date('YmdHi', $earliest),
                sprintf('PON %d: %d ONUs offline since %s (%s)', $pon, count($best), date('H:i', $earliest), implode(', ', $parts))
            );
        }

        return $suppressed;
    }

    private function evaluateReachability(int $oltId, bool $syncOk, string $nowStr): void
    {
        $key = "olt:{$oltId}:unreachable";
        if ($syncOk) {
            if ($this->hasOpenGroup($key)) {
                $this->resolveGroup($nowStr, $key);
                $this->createEvent($nowStr, 'olt_online', 'info', $oltId, null, null, null, 'OLT is Online');
                $nameStmt = $this->pdo->prepare('SELECT name FROM tbl_epon_olts WHERE id = ? LIMIT 1');
                $nameStmt->execute([$oltId]);
                $oltName = (string) ($nameStmt->fetchColumn() ?: "OLT #{$oltId}");
                epon_notify_telegram("🟢 {$oltName}: OLT is Online");
            }
            return;
        }
        $stmt = $this->pdo->prepare('SELECT ok FROM tbl_epon_sync_runs WHERE olt_id = ? ORDER BY id DESC LIMIT 2');
        $stmt->execute([$oltId]);
        $runs = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($runs) >= 2 && (int) $runs[0] === 0 && (int) $runs[1] === 0) {
            if (!$this->hasOpenGroup($key)) {
                $this->createEvent($nowStr, 'olt_unreachable', 'critical', $oltId, null, null, $key, 'OLT is Offline');
                $nameStmt = $this->pdo->prepare('SELECT name FROM tbl_epon_olts WHERE id = ? LIMIT 1');
                $nameStmt->execute([$oltId]);
                $oltName = (string) ($nameStmt->fetchColumn() ?: "OLT #{$oltId}");
                epon_notify_telegram("🔴 {$oltName}: OLT is Offline");
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function loadActiveOnus(int $oltId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.id, o.pon, o.onu_id, o.mac, o.status, o.rx_dbm, o.last_dereg_at, o.last_dereg_reason,
                    s.offline_streak, s.rx_red_streak, s.rx_ok_streak
             FROM tbl_epon_onus o
             LEFT JOIN tbl_epon_onu_alert_state s ON s.onu_id = o.id
             WHERE o.olt_id = ? AND o.missing_since IS NULL'
        );
        $stmt->execute([$oltId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function hasOpenGroup(string $groupKey): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM tbl_epon_events WHERE group_key = ? AND resolved_at IS NULL LIMIT 1');
        $stmt->execute([$groupKey]);
        return $stmt->fetchColumn() !== false;
    }

    private function openOnce(string $ts, string $type, string $severity, int $oltId, ?int $pon, ?int $onuId, string $groupKey, string $message): void
    {
        if (!$this->hasOpenGroup($groupKey)) {
            $this->createEvent($ts, $type, $severity, $oltId, $pon, $onuId, $groupKey, $message);
        }
    }

    private function createEvent(string $ts, string $type, string $severity, int $oltId, ?int $pon, ?int $onuId, ?string $groupKey, string $message): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tbl_epon_events (ts, type, severity, olt_id, pon, onu_id, group_key, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$ts, $type, $severity, $oltId, $pon, $onuId, $groupKey, $message]);
    }

    private function resolveGroup(string $ts, string $groupKey): void
    {
        $stmt = $this->pdo->prepare('UPDATE tbl_epon_events SET resolved_at = ? WHERE group_key = ? AND resolved_at IS NULL');
        $stmt->execute([$ts, $groupKey]);
    }
}

final class EponSyncWorker
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ?EponAlertsEngine $alerts = null
    ) {
    }

    /** @return array{ok: bool, rows: int, error: ?string, skipped?: bool} */
    public function syncOlt(int $oltId, EponVsolDriver $driver, ?DateTimeImmutable $now = null): array
    {
        $alerts = $this->alerts ?? new EponAlertsEngine($this->pdo);

        try {
            return epon_with_lock($oltId, function () use ($oltId, $driver, $now, $alerts): array {
                $startedAt = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
                try {
                    $snapshot = $driver->fetchSnapshot();
                    $count = count($snapshot);
                    $prevActive = $this->countActiveOnus($oltId);

                    if ($prevActive > 0 && $count < ($prevActive * 0.5)) {
                        throw new RuntimeException("Snapshot count dropped by >50% ({$count} vs previous {$prevActive}); aborting.");
                    }

                    $finishedAt = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
                    $this->applySnapshot($oltId, $snapshot, $finishedAt);
                    $this->refreshIdentity($oltId, $driver);
                    try {
                        $ports = $driver->fetchPorts();
                        $nameStmt = $this->pdo->prepare('SELECT name FROM tbl_epon_olts WHERE id = ? LIMIT 1');
                        $nameStmt->execute([$oltId]);
                        $oltName = (string) ($nameStmt->fetchColumn() ?: "OLT #{$oltId}");
                        epon_check_ports_alerts($this->pdo, $oltId, $oltName, $ports, $finishedAt);
                    } catch (Throwable) {
                        // Port alert check must never fail ONU sync.
                    }
                    $this->recordRun($oltId, $startedAt, $finishedAt, true, $count, null);
                    $alerts->evaluateAfterSync($oltId, true, $now);

                    return ['ok' => true, 'rows' => $count, 'error' => null];
                } catch (Throwable $e) {
                    $finishedAt = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
                    $this->recordRun($oltId, $startedAt, $finishedAt, false, 0, $e->getMessage());
                    $alerts->evaluateAfterSync($oltId, false, $now);

                    return ['ok' => false, 'rows' => 0, 'error' => $e->getMessage()];
                } finally {
                    $driver->close();
                }
            }, true);
        } catch (EponLockBusyException) {
            $driver->close();
            return ['ok' => false, 'skipped' => true, 'rows' => 0, 'error' => 'Sync already in progress for this OLT.'];
        }
    }

    /** @param list<array<string, mixed>> $snapshot */
    private function applySnapshot(int $oltId, array $snapshot, string $nowStr): void
    {
        $existing = [];
        $stmt = $this->pdo->prepare('SELECT * FROM tbl_epon_onus WHERE olt_id = ?');
        $stmt->execute([$oltId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $existing[$row['pon'] . ':' . $row['onu_id']] = $row;
        }

        $seen = [];
        $this->pdo->beginTransaction();
        try {
            foreach ($snapshot as $row) {
                $key = ((int) $row['pon']) . ':' . ((int) $row['onu_id']);
                $seen[$key] = true;
                $prev = $existing[$key] ?? null;

                if ($prev === null) {
                    $dbId = $this->insertOnu($oltId, $row, $nowStr);
                    $this->insertMetric($dbId, $nowStr, (string) $row['status'], $row['rx_dbm'], $row['tx_dbm'], (int) $row['distance_m']);
                    continue;
                }

                $dbId = (int) $prev['id'];
                if ($this->rowChanged($prev, $row)) {
                    $this->updateOnu($dbId, $row, $nowStr);
                } else {
                    $this->pdo->prepare('UPDATE tbl_epon_onus SET last_seen = ? WHERE id = ?')->execute([$nowStr, $dbId]);
                }

                if ($this->shouldRecordMetric($dbId, $prev, $row, $nowStr)) {
                    $this->insertMetric($dbId, $nowStr, (string) $row['status'], $row['rx_dbm'], $row['tx_dbm'], (int) $row['distance_m']);
                }
            }

            foreach ($existing as $key => $prev) {
                if (!isset($seen[$key]) && $prev['missing_since'] === null) {
                    $this->pdo->prepare('UPDATE tbl_epon_onus SET missing_since = ? WHERE id = ?')
                        ->execute([$nowStr, (int) $prev['id']]);
                }
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function countActiveOnus(int $oltId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM tbl_epon_onus WHERE olt_id = ? AND missing_since IS NULL');
        $stmt->execute([$oltId]);
        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $row */
    private function insertOnu(int $oltId, array $row, string $nowStr): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tbl_epon_onus (
                olt_id, pon, onu_id, mac, mac_norm, connected_macs, connected_macs_norm, connected_devices_json,
                status, distance_m, uptime_sec, last_reg_at, last_dereg_at, last_dereg_reason,
                vendor, model, hw_ver, sw_ver, description, type,
                rx_dbm, tx_dbm, temp_c, volt_v, bias_ma, first_seen, last_seen, missing_since
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)'
        );
        $stmt->execute([
            $oltId, $row['pon'], $row['onu_id'],
            epon_utf8_nn((string) $row['mac']), epon_utf8_nn((string) $row['mac_norm']),
            epon_utf8($row['connected_macs'] ?? null), epon_utf8($row['connected_macs_norm'] ?? null),
            epon_utf8($row['connected_devices_json'] ?? null),
            epon_utf8_nn((string) $row['status']), (int) $row['distance_m'], (int) $row['uptime_sec'],
            $this->mysqlDt($row['last_reg_at'] ?? null), $this->mysqlDt($row['last_dereg_at'] ?? null),
            epon_utf8($row['last_dereg_reason'] ?? null),
            epon_utf8($row['vendor'] ?? null), epon_utf8($row['model'] ?? null),
            epon_utf8($row['hw_ver'] ?? null), epon_utf8($row['sw_ver'] ?? null),
            epon_utf8($row['description'] ?? null), epon_utf8($row['type'] ?? null),
            $row['rx_dbm'], $row['tx_dbm'], $row['temp_c'], $row['volt_v'], $row['bias_ma'],
            $nowStr, $nowStr,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $row */
    private function updateOnu(int $dbId, array $row, string $nowStr): void
    {
        $statusVal = epon_utf8_nn((string) $row['status']);
        $stmt = $this->pdo->prepare(
            'UPDATE tbl_epon_onus SET
                mac = ?, mac_norm = ?, connected_macs = ?, connected_macs_norm = ?, connected_devices_json = ?, status = ?,
                distance_m = CASE WHEN ? > 0 THEN ? ELSE distance_m END, uptime_sec = ?,
                last_reg_at = ?, last_dereg_at = ?, last_dereg_reason = ?,
                vendor = COALESCE(?, vendor), model = COALESCE(?, model), hw_ver = COALESCE(?, hw_ver), sw_ver = COALESCE(?, sw_ver), description = COALESCE(?, description), type = COALESCE(?, type),
                rx_dbm = CASE WHEN ? = "online" THEN COALESCE(?, rx_dbm) ELSE ? END,
                tx_dbm = CASE WHEN ? = "online" THEN COALESCE(?, tx_dbm) ELSE ? END,
                temp_c = CASE WHEN ? = "online" THEN COALESCE(?, temp_c) ELSE ? END,
                volt_v = CASE WHEN ? = "online" THEN COALESCE(?, volt_v) ELSE ? END,
                bias_ma = CASE WHEN ? = "online" THEN COALESCE(?, bias_ma) ELSE ? END,
                last_seen = ?, missing_since = NULL
            WHERE id = ?'
        );
        $stmt->execute([
            epon_utf8_nn((string) $row['mac']), epon_utf8_nn((string) $row['mac_norm']),
            epon_utf8($row['connected_macs'] ?? null), epon_utf8($row['connected_macs_norm'] ?? null),
            epon_utf8($row['connected_devices_json'] ?? null),
            $statusVal, (int) $row['distance_m'], (int) $row['distance_m'], (int) $row['uptime_sec'],
            $this->mysqlDt($row['last_reg_at'] ?? null), $this->mysqlDt($row['last_dereg_at'] ?? null),
            epon_utf8($row['last_dereg_reason'] ?? null),
            epon_utf8($row['vendor'] ?? null), epon_utf8($row['model'] ?? null),
            epon_utf8($row['hw_ver'] ?? null), epon_utf8($row['sw_ver'] ?? null),
            epon_utf8($row['description'] ?? null), epon_utf8($row['type'] ?? null),
            $statusVal, $row['rx_dbm'], $row['rx_dbm'],
            $statusVal, $row['tx_dbm'], $row['tx_dbm'],
            $statusVal, $row['temp_c'], $row['temp_c'],
            $statusVal, $row['volt_v'], $row['volt_v'],
            $statusVal, $row['bias_ma'], $row['bias_ma'],
            $nowStr, $dbId,
        ]);
    }

    /** @param array<string, mixed> $prev @param array<string, mixed> $row */
    private function rowChanged(array $prev, array $row): bool
    {
        if ($prev['missing_since'] !== null) {
            return true;
        }
        foreach (['mac', 'mac_norm', 'connected_macs', 'connected_macs_norm', 'connected_devices_json', 'status', 'last_dereg_reason', 'vendor', 'model', 'hw_ver', 'sw_ver', 'description', 'type'] as $f) {
            if (($prev[$f] ?? null) !== ($row[$f] ?? null)) {
                return true;
            }
        }
        foreach (['last_reg_at', 'last_dereg_at'] as $f) {
            if (($prev[$f] ?? null) !== $this->mysqlDt($row[$f] ?? null)) {
                return true;
            }
        }
        if (((int) $row['distance_m'] > 0 && (int) $prev['distance_m'] !== (int) $row['distance_m']) || (int) $prev['uptime_sec'] !== (int) $row['uptime_sec']) {
            return true;
        }
        foreach (['rx_dbm', 'tx_dbm', 'temp_c', 'volt_v', 'bias_ma'] as $f) {
            $a = $prev[$f] === null ? null : (float) $prev[$f];
            $b = $row[$f] === null ? null : (float) $row[$f];
            if ($row['status'] === 'online' && $b === null) {
                continue;
            }
            if ($a !== $b) {
                return true;
            }
        }
        return false;
    }

    /** @param array<string, mixed> $prev @param array<string, mixed> $row */
    private function shouldRecordMetric(int $onuDbId, array $prev, array $row, string $nowStr): bool
    {
        if ($prev['status'] !== $row['status']) {
            return true;
        }
        $prevRx = $prev['rx_dbm'] === null ? null : (float) $prev['rx_dbm'];
        $currRx = $row['rx_dbm'] === null ? null : (float) $row['rx_dbm'];
        if (($prevRx === null) !== ($currRx === null)) {
            return true;
        }
        if ($prevRx !== null && $currRx !== null && abs($currRx - $prevRx) > 1.0) {
            return true;
        }
        $stmt = $this->pdo->prepare('SELECT MAX(ts) FROM tbl_epon_onu_metrics WHERE onu_id = ?');
        $stmt->execute([$onuDbId]);
        $lastTs = $stmt->fetchColumn();
        return !is_string($lastTs) || $lastTs === '' || (strtotime($nowStr) - strtotime($lastTs)) >= 3600;
    }

    private function insertMetric(int $onuDbId, string $ts, string $status, mixed $rx, mixed $tx, int $dist): void
    {
        $this->pdo->prepare('INSERT INTO tbl_epon_onu_metrics (onu_id, ts, status, rx_dbm, tx_dbm, distance_m) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$onuDbId, $ts, $status, $rx, $tx, $dist]);
    }

    private function refreshIdentity(int $oltId, EponVsolDriver $driver): void
    {
        try {
            $id = $driver->identify();
        } catch (Throwable) {
            return;
        }
        $model = trim(epon_utf8_nn($id['model']));
        $sw = trim(epon_utf8_nn($id['sw_version']));
        if ($model !== '' || $sw !== '') {
            $this->pdo->prepare('UPDATE tbl_epon_olts SET model = COALESCE(NULLIF(?, ""), model), sw_version = COALESCE(NULLIF(?, ""), sw_version) WHERE id = ?')
                ->execute([$model, $sw, $oltId]);
        }
    }

    private function recordRun(int $oltId, string $start, string $finish, bool $ok, int $rows, ?string $error): void
    {
        $this->pdo->prepare('INSERT INTO tbl_epon_sync_runs (olt_id, started_at, finished_at, ok, `rows`, error) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$oltId, $start, $finish, $ok ? 1 : 0, $rows, epon_utf8($error)]);
        $this->pdo->prepare('UPDATE tbl_epon_olts SET last_sync_at = ?, status = ? WHERE id = ?')
            ->execute([$finish, $ok ? 'ok' : 'error', $oltId]);
    }

    private function mysqlDt(mixed $value): ?string
    {
        return (is_string($value) && $value !== '') ? str_replace('/', '-', $value) : null;
    }
}

final class EponOnuActions
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array{ok: bool, audit_id: int, error?: string} */
    public function changeVlan(int $onuDbId, int $ispId, int $userId, string $username, string $ip): array
    {
        $onu = $this->loadOnu($onuDbId);
        $ispStmt = $this->pdo->prepare('SELECT * FROM tbl_epon_isps WHERE id = ? AND enabled = 1 LIMIT 1');
        $ispStmt->execute([$ispId]);
        $isp = $ispStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($isp)) {
            throw new InvalidArgumentException('ISP / VLAN profile not found or disabled.');
        }
        if ($isp['olt_id'] !== null && (int) $isp['olt_id'] !== (int) $onu['olt_id']) {
            throw new InvalidArgumentException('VLAN profile belongs to a different OLT.');
        }

        $target = [
            'mode' => (string) $isp['mode'],
            'pvid' => $isp['mode'] === 'tag' ? (int) $isp['vlan_id'] : null,
            'pri' => $isp['mode'] === 'tag' ? (int) $isp['pri'] : null,
        ];

        return $this->applyVlan($onu, $target, $ispId, 'change_vlan', $userId, $username, $ip);
    }

    /** @return array{ok: bool, audit_id: int, error?: string} */
    public function updateDescription(int $onuDbId, string $description, int $userId, string $username, string $ip): array
    {
        $clean = trim($description);
        if (preg_match('/^[A-Za-z0-9._@-]{1,32}$/', $clean) !== 1) {
            throw new InvalidArgumentException('Description must be 1-32 chars (A-Za-z0-9._@-; no spaces).');
        }
        $onu = $this->loadOnu($onuDbId);

        return $this->runLocked($onu, 'change_description', $userId, $username, $ip, function (EponVsolDriver $d) use ($onu, $onuDbId, $clean): array {
            $res = $d->setOnuDescription((int) $onu['pon'], (int) $onu['onu_id'], $clean);
            $d->saveConfig();
            $res['commands'][] = 'write';
            $this->pdo->prepare('UPDATE tbl_epon_onus SET description = ? WHERE id = ?')->execute([$clean, $onuDbId]);
            return $res + ['before' => ['description' => $onu['description']], 'after' => ['description' => $clean]];
        });
    }

    /** @return array{ok: bool, audit_id: int, error?: string} */
    public function rebootOnu(int $onuDbId, int $userId, string $username, string $ip): array
    {
        $onu = $this->loadOnu($onuDbId);
        return $this->runLocked($onu, 'onu_reboot', $userId, $username, $ip, static fn (EponVsolDriver $d): array => $d->rebootOnu((int) $onu['pon'], (int) $onu['onu_id']));
    }

    /** @return array{ok: bool, audit_id: int, error?: string} */
    public function clearOnuMac(int $onuDbId, int $userId, string $username, string $ip): array
    {
        $onu = $this->loadOnu($onuDbId);
        return $this->runLocked($onu, 'onu_clear_mac', $userId, $username, $ip, static fn (EponVsolDriver $d): array => $d->clearOnuMac((int) $onu['pon'], (int) $onu['onu_id']));
    }

    /** @param array<string, mixed> $onu @param array{mode: string, pvid: ?int, pri: ?int} $target @return array{ok: bool, audit_id: int, error?: string} */
    private function applyVlan(array $onu, array $target, ?int $ispId, string $action, int $userId, string $username, string $ip): array
    {
        $oltId = (int) $onu['olt_id'];
        $pon = (int) $onu['pon'];
        $onuNum = (int) $onu['onu_id'];
        $dbId = (int) $onu['id'];

        return epon_with_lock($oltId, function () use ($onu, $oltId, $pon, $onuNum, $dbId, $target, $ispId, $action, $userId, $username, $ip): array {
            $driver = epon_driver_for_olt($onu, false);
            $commands = [];
            $raw = [];
            $result = 'ok';
            $error = null;
            $before = ['mode' => null, 'pvid' => null, 'pri' => null];
            $after = $before;

            try {
                $before = $driver->readOnuVlan($pon, $onuNum);
                if ($this->vlanEquals($before, $target)) {
                    throw new InvalidArgumentException('Target VLAN matches current ONU VLAN configuration.');
                }

                $write = $driver->setOnuVlan($pon, $onuNum, $target['mode'], $target['pvid'], $target['pri'] ?? 1);
                $commands = $write['commands'];
                $raw[] = $write['raw_output'];

                $verified = $driver->readOnuVlan($pon, $onuNum);
                if (!$this->vlanEquals($verified, $target)) {
                    $result = 'failed';
                    $error = 'VLAN verification failed; auto-restored previous config.';
                    $restore = $driver->setOnuVlan($pon, $onuNum, $before['mode'], $before['pvid'], $before['pri'] ?? 1);
                    $commands = array_merge($commands, $restore['commands']);
                    $raw[] = $restore['raw_output'];
                    $after = $before;
                } else {
                    $driver->saveConfig();
                    $commands[] = 'write';
                    $after = $verified;
                    $this->pdo->prepare('UPDATE tbl_epon_onus SET vlan_mode = ?, pvid = ?, pri = ?, isp_id = ?, vlan_checked_at = ? WHERE id = ?')
                        ->execute([$verified['mode'], $verified['pvid'], $verified['pri'], $ispId, date('Y-m-d H:i:s'), $dbId]);
                }
            } catch (Throwable $e) {
                $result = 'failed';
                $error = $e->getMessage();
            } finally {
                $driver->close();
            }

            $auditId = epon_audit_log(
                $this->pdo, $userId, $username, $ip, $action, $result,
                $oltId, $pon, $onuNum, (string) $onu['mac'],
                $before, $after, $commands, implode("\n", $raw), $error
            );

            return $result === 'ok'
                ? ['ok' => true, 'audit_id' => $auditId]
                : ['ok' => false, 'audit_id' => $auditId, 'error' => $error ?? 'Change failed.'];
        });
    }

    /** @param array<string, mixed> $onu @param callable(EponVsolDriver): array<string, mixed> $fn @return array{ok: bool, audit_id: int, error?: string} */
    private function runLocked(array $onu, string $action, int $userId, string $username, string $ip, callable $fn): array
    {
        $oltId = (int) $onu['olt_id'];
        return epon_with_lock($oltId, function () use ($onu, $oltId, $action, $userId, $username, $ip, $fn): array {
            $driver = epon_driver_for_olt($onu, false);
            $commands = [];
            $raw = '';
            $before = null;
            $after = null;
            $result = 'ok';
            $error = null;

            try {
                $res = $fn($driver);
                $commands = $res['commands'] ?? [];
                $raw = (string) ($res['raw_output'] ?? '');
                $before = $res['before'] ?? null;
                $after = $res['after'] ?? null;
            } catch (Throwable $e) {
                $result = 'failed';
                $error = $e->getMessage();
            } finally {
                $driver->close();
            }

            $auditId = epon_audit_log(
                $this->pdo, $userId, $username, $ip, $action, $result,
                $oltId, (int) $onu['pon'], (int) $onu['onu_id'], (string) $onu['mac'],
                $before, $after, $commands, $raw, $error
            );

            return $result === 'ok'
                ? ['ok' => true, 'audit_id' => $auditId]
                : ['ok' => false, 'audit_id' => $auditId, 'error' => $error ?? 'Action failed.'];
        });
    }

    /** @return array<string, mixed> */
    private function loadOnu(int $onuDbId): array
    {
        $row = epon_load_onu_with_olt($this->pdo, $onuDbId);
        if ($row === null) {
            throw new InvalidArgumentException('ONU not found.');
        }
        if ($row['missing_since'] !== null) {
            throw new InvalidArgumentException('Cannot perform action on a missing ONU.');
        }
        return $row;
    }

    /** @param array{mode: ?string, pvid: ?int, pri: ?int} $a @param array{mode: string, pvid: ?int, pri: ?int} $b */
    private function vlanEquals(array $a, array $b): bool
    {
        if ($a['mode'] !== $b['mode']) {
            return false;
        }
        return $a['mode'] === 'transparent' || ($a['pvid'] === $b['pvid'] && $a['pri'] === $b['pri']);
    }
}

// ============================================================================
// Admin Routes & Views
// ============================================================================

function epon_paginate(int $totalRows, array $baseParams = []): array
{
    $perPage = EPON_PER_PAGE;
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page = max(1, (int) ($_GET['p'] ?? 1));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;
    $filtered = array_filter($baseParams, static fn ($v): bool => $v !== null && $v !== '');
    $query = $filtered !== [] ? '&' . http_build_query($filtered) : '';
    return [
        'page' => $page,
        'per_page' => $perPage,
        'total_rows' => $totalRows,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'query' => $query,
    ];
}

function epon_assign_pagination(string $route, array $pg, int $returnedCount): void
{
    global $ui;
    $totalPages = $pg['total_pages'];
    $page = $pg['page'];
    $adjacents = 2;
    $pages = [];
    if ($totalPages > 1) {
        $lpm1 = $totalPages - 1;
        if ($totalPages < 7 + ($adjacents * 2)) {
            for ($i = 1; $i <= $totalPages; $i++) {
                $pages[] = $i;
            }
        } elseif ($page < 1 + ($adjacents * 2)) {
            for ($i = 1; $i < 4 + ($adjacents * 2); $i++) {
                $pages[] = $i;
            }
            $pages[] = '...';
            $pages[] = $lpm1;
            $pages[] = $totalPages;
        } elseif ($totalPages - ($adjacents * 2) > $page && $page > ($adjacents * 2)) {
            $pages[] = 1;
            $pages[] = 2;
            $pages[] = '...';
            for ($i = $page - $adjacents; $i <= $page + $adjacents; $i++) {
                $pages[] = $i;
            }
            $pages[] = '...';
            $pages[] = $lpm1;
            $pages[] = $totalPages;
        } else {
            $pages[] = 1;
            $pages[] = 2;
            $pages[] = '...';
            for ($i = $totalPages - (2 + ($adjacents * 2)); $i <= $totalPages; $i++) {
                $pages[] = $i;
            }
        }
    }

    $ui->assign('total_rows', $pg['total_rows']);
    $ui->assign('paginator', $totalPages > 1 ? [
        'count' => $totalPages,
        'limit' => $pg['per_page'],
        'startpoint' => $pg['offset'],
        'url' => epon_url($route) . $pg['query'] . '&p=',
        'page' => $page,
        'pages' => $pages,
        'prev' => $page > 1 ? $page - 1 : '',
        'next' => $page < $totalPages ? $page + 1 : '',
    ] : null);
}

function epon_boot_ui(string $title, string $tab, bool $requireAdmin = false): array
{
    global $ui;
    _admin();
    $adminObj = Admin::_info();
    $admin = (is_object($adminObj) && method_exists($adminObj, 'as_array'))
        ? $adminObj->as_array()
        : (array) $adminObj;

    if ($requireAdmin && !epon_is_admin($admin)) {
        _alert(Lang::T('You do not have permission to access this page'), 'danger', 'plugin/eponmanager');
        exit;
    }
    if (!epon_can_view($admin)) {
        _alert(Lang::T('You do not have permission to access this page'), 'danger', 'dashboard');
        exit;
    }

    $ui->assign('_title', $title);
    $ui->assign('_system_menu', 'eponmanager');
    $ui->assign('_admin', $admin);
    $ui->assign('epon_tab', $tab);
    $ui->assign('epon_version', EPON_MANAGER_VERSION);
    $ui->assign('epon_is_admin', epon_is_admin($admin));
    $ui->assign('epon_can_debug', epon_can_debug($admin));
    $ui->assign('epon_csrf', epon_csrf_token());
    $ui->assign('epon_open_alerts', epon_open_alerts_count());
    $ui->assign('epon_cron_cmd', '*/5 * * * * php ' . __FILE__ . ' --cron >> /var/log/epon_sync.log 2>&1');

    return $admin;
}

function epon_render(string $template): void
{
    global $ui;
    $ui->assign('epon_nav_tpl', EPON_PLUGIN_DIR . '/ui/eponmanager/_nav.tpl');
    $ui->display(EPON_PLUGIN_DIR . '/ui/eponmanager/' . $template);
}

function epon_require_post_csrf(string $redirectUrl): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        r2($redirectUrl, 'e', Lang::T('Invalid request method.'));
        exit;
    }
    if (!epon_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
        r2($redirectUrl, 'e', Lang::T('Security token expired. Please try again.'));
        exit;
    }
}

function eponmanager(): void
{
    global $ui;
    epon_boot_ui(Lang::T('EPON Manager'), 'dashboard');

    $pdo = ORM::get_db();
    $stats = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'online' THEN 1 ELSE 0 END) AS online_count,
                SUM(CASE WHEN status = 'offline' THEN 1 ELSE 0 END) AS offline_count,
                SUM(CASE WHEN status = 'online' AND (rx_dbm < -26 OR rx_dbm > -7) THEN 1 ELSE 0 END) AS rx_red
         FROM tbl_epon_onus WHERE missing_since IS NULL"
    )->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'online_count' => 0, 'offline_count' => 0, 'rx_red' => 0];

    $olts = $pdo->query(
        "SELECT l.*,
                COUNT(o.id) AS onu_total,
                SUM(CASE WHEN o.status = 'online' THEN 1 ELSE 0 END) AS onu_online,
                SUM(CASE WHEN o.status = 'offline' THEN 1 ELSE 0 END) AS onu_offline
         FROM tbl_epon_olts l
         LEFT JOIN tbl_epon_onus o ON o.olt_id = l.id AND o.missing_since IS NULL
         GROUP BY l.id
         ORDER BY l.id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($olts as &$oltRow) {
        $oltRow['last_sync_ago'] = epon_time_ago($oltRow['last_sync_at'] ?? null);
    }
    unset($oltRow);

    $recentEvents = $pdo->query(
        "SELECT e.*, l.name AS olt_name
         FROM tbl_epon_events e
         LEFT JOIN tbl_epon_olts l ON l.id = e.olt_id
         WHERE e.resolved_at IS NULL AND e.severity = 'critical'
         ORDER BY e.ts DESC LIMIT 8"
    )->fetchAll(PDO::FETCH_ASSOC);

    $ui->assign('stats', $stats);
    $ui->assign('olts', $olts);
    $ui->assign('recent_events', $recentEvents);
    epon_render('dashboard.tpl');
}

function eponmanager_olts(): void
{
    global $ui, $config;
    epon_boot_ui(Lang::T('OLT Devices'), 'olts', true);
    $pdo = ORM::get_db();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        epon_require_post_csrf(epon_url('plugin/eponmanager_olts'));
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'info_json') {
            header('Content-Type: application/json; charset=utf-8');
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM tbl_epon_olts WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $olt = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($olt)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'OLT not found.']);
                exit;
            }
            try {
                $info = epon_with_lock($id, static function () use ($olt): array {
                    $driver = epon_driver_for_olt($olt, true);
                    try {
                        return $driver->fetchSystemInfo();
                    } finally {
                        $driver->close();
                    }
                });
                $pdo->prepare('UPDATE tbl_epon_olts SET model = COALESCE(NULLIF(?, ""), model), sw_version = COALESCE(NULLIF(?, ""), sw_version), status = "ok" WHERE id = ?')
                    ->execute([$info['model'] ?? '', $info['sw_version'] ?? '', $id]);
                $ponStmt = $pdo->prepare(
                    "SELECT pon,
                            SUM(CASE WHEN status = 'online' THEN 1 ELSE 0 END) AS online_count,
                            SUM(CASE WHEN status = 'offline' THEN 1 ELSE 0 END) AS offline_count
                     FROM tbl_epon_onus
                     WHERE olt_id = ? AND missing_since IS NULL
                     GROUP BY pon
                     ORDER BY pon ASC"
                );
                $ponStmt->execute([$id]);
                $descMap = json_decode((string) ($config['epon_port_descs'] ?? ''), true);
                $oltDescs = is_array($descMap[(string) $id] ?? null) ? $descMap[(string) $id] : [];
                $pons = array_map(static fn (array $r): array => [
                    'pon' => (int) $r['pon'],
                    'online' => (int) $r['online_count'],
                    'offline' => (int) $r['offline_count'],
                    'description' => (string) ($oltDescs['epon0/' . (int) $r['pon']] ?? ''),
                ], $ponStmt->fetchAll(PDO::FETCH_ASSOC));
                echo json_encode(['ok' => true, 'name' => $olt['name'], 'olt_id' => $id, 'info' => $info, 'pons' => $pons]);
            } catch (Throwable $e) {
                http_response_code(500);
                echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
            }
            exit;
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM tbl_epon_olts WHERE id = ?')->execute([$id]);
                r2(U . 'plugin/eponmanager_olts', 's', Lang::T('OLT deleted.'));
                exit;
            }
        }

        if ($action === 'test') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM tbl_epon_olts WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $olt = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($olt)) {
                r2(U . 'plugin/eponmanager_olts', 'e', Lang::T('OLT not found.'));
                exit;
            }
            try {
                $info = epon_with_lock($id, static function () use ($olt): array {
                    $driver = epon_driver_for_olt($olt, true);
                    try {
                        return $driver->identify();
                    } finally {
                        $driver->close();
                    }
                });
                $pdo->prepare('UPDATE tbl_epon_olts SET model = COALESCE(NULLIF(?, ""), model), sw_version = COALESCE(NULLIF(?, ""), sw_version), status = "ok" WHERE id = ?')
                    ->execute([$info['model'], $info['sw_version'], $id]);
                $modelLabel = trim((string) ($info['model'] ?? ''));
                $verLabel = trim((string) ($info['sw_version'] ?? ''));
                if ($modelLabel !== '' && $verLabel !== '') {
                    $connMsg = "Connected: {$modelLabel} ({$verLabel})";
                } elseif ($modelLabel !== '') {
                    $connMsg = "Connected: {$modelLabel}";
                } elseif ($verLabel !== '') {
                    $connMsg = "Connected to {$olt['name']} ({$verLabel})";
                } else {
                    $connMsg = "Connected to {$olt['name']}.";
                }
                if (trim((string) ($olt['snmp_v3_user'] ?? '')) !== '' || !empty($olt['snmp_community_enc'])) {
                    $snmpRes = epon_poll_port_history($pdo, $olt, date('Y-m-d H:i:s'));
                    if ($snmpRes['ok'] && str_starts_with($snmpRes['source'], 'snmp_')) {
                        $connMsg .= ' | ' . epon_format_source($snmpRes['source']) . " OK ({$snmpRes['count']} ports)";
                    } elseif (!$snmpRes['ok']) {
                        $connMsg .= ' | SNMP failed';
                    }
                }
                r2(U . 'plugin/eponmanager_olts', 's', epon_toast_text($connMsg));
                exit;
            } catch (Throwable $e) {
                r2(U . 'plugin/eponmanager_olts', 'e', epon_toast_text('Connection failed: ' . $e->getMessage()));
                exit;
            }
        }

        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $host = trim((string) ($_POST['host'] ?? ''));
            $port = max(1, min(65535, (int) ($_POST['port'] ?? 23)));
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $enablePass = (string) ($_POST['enable_password'] ?? '');
            $snmpPort = max(1, min(65535, (int) ($_POST['snmp_port'] ?? 161)));
            $snmpCommunity = trim((string) ($_POST['snmp_community'] ?? ''));
            $snmpV3User = trim((string) ($_POST['snmp_v3_user'] ?? ''));
            $snmpV3AuthProto = in_array(strtoupper((string) ($_POST['snmp_v3_auth_proto'] ?? 'SHA')), ['SHA', 'MD5'], true)
                ? strtoupper((string) $_POST['snmp_v3_auth_proto'])
                : 'SHA';
            $snmpV3AuthPass = (string) ($_POST['snmp_v3_auth_pass'] ?? '');
            $snmpV3PrivProto = in_array(strtoupper((string) ($_POST['snmp_v3_priv_proto'] ?? 'AES')), ['AES', 'DES', 'NONE'], true)
                ? strtoupper((string) $_POST['snmp_v3_priv_proto'])
                : 'AES';
            $snmpV3PrivPass = (string) ($_POST['snmp_v3_priv_pass'] ?? '');

            if ($name === '' || $host === '' || $username === '') {
                r2(U . 'plugin/eponmanager_olts', 'e', Lang::T('Name, host, and username are required.'));
                exit;
            }

            if ($id > 0) {
                $existing = $pdo->prepare('SELECT snmp_v3_priv_pass_enc FROM tbl_epon_olts WHERE id = ? LIMIT 1');
                $existing->execute([$id]);
                $hasSavedPrivPass = !empty($existing->fetchColumn());
                if ($snmpV3User !== '' && in_array($snmpV3PrivProto, ['AES', 'DES'], true) && $snmpV3PrivPass === '' && !$hasSavedPrivPass) {
                    r2(U . 'plugin/eponmanager_olts', 'e', Lang::T('SNMPv3 Privacy Password is required for ' . $snmpV3PrivProto . '.'));
                    exit;
                }
                $pdo->prepare('UPDATE tbl_epon_olts SET name=?, host=?, port=?, username=?, snmp_port=?, snmp_v3_user=?, snmp_v3_auth_proto=?, snmp_v3_priv_proto=?, snmp_version=NULL WHERE id=?')
                    ->execute([$name, $host, $port, $username, $snmpPort, $snmpV3User !== '' ? $snmpV3User : null, $snmpV3AuthProto, $snmpV3PrivProto, $id]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE tbl_epon_olts SET password_enc=? WHERE id=?')
                        ->execute([epon_encrypt($password), $id]);
                }
                if ($enablePass !== '') {
                    $pdo->prepare('UPDATE tbl_epon_olts SET enable_enc=? WHERE id=?')
                        ->execute([epon_encrypt($enablePass), $id]);
                }
                if ($snmpCommunity !== '') {
                    $pdo->prepare('UPDATE tbl_epon_olts SET snmp_community_enc=? WHERE id=?')
                        ->execute([epon_encrypt($snmpCommunity), $id]);
                }
                if ($snmpV3AuthPass !== '') {
                    $pdo->prepare('UPDATE tbl_epon_olts SET snmp_v3_auth_pass_enc=? WHERE id=?')
                        ->execute([epon_encrypt($snmpV3AuthPass), $id]);
                }
                if ($snmpV3PrivPass !== '') {
                    $pdo->prepare('UPDATE tbl_epon_olts SET snmp_v3_priv_pass_enc=? WHERE id=?')
                        ->execute([epon_encrypt($snmpV3PrivPass), $id]);
                }
                r2(U . 'plugin/eponmanager_olts', 's', Lang::T('OLT updated.'));
                exit;
            }

            if ($password === '') {
                r2(U . 'plugin/eponmanager_olts', 'e', Lang::T('Password is required for a new OLT.'));
                exit;
            }
            if ($snmpV3User !== '' && in_array($snmpV3PrivProto, ['AES', 'DES'], true) && $snmpV3PrivPass === '') {
                r2(U . 'plugin/eponmanager_olts', 'e', Lang::T('SNMPv3 Privacy Password is required for ' . $snmpV3PrivProto . '.'));
                exit;
            }
            $pdo->prepare(
                'INSERT INTO tbl_epon_olts
                    (name, host, port, transport, username, password_enc, enable_enc,
                     snmp_port, snmp_community_enc, snmp_v3_user, snmp_v3_auth_proto, snmp_v3_auth_pass_enc, snmp_v3_priv_proto, snmp_v3_priv_pass_enc)
                 VALUES (?, ?, ?, "telnet", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $name,
                $host,
                $port,
                $username,
                epon_encrypt($password),
                $enablePass !== '' ? epon_encrypt($enablePass) : null,
                $snmpPort,
                $snmpCommunity !== '' ? epon_encrypt($snmpCommunity) : null,
                $snmpV3User !== '' ? $snmpV3User : null,
                $snmpV3AuthProto,
                $snmpV3AuthPass !== '' ? epon_encrypt($snmpV3AuthPass) : null,
                $snmpV3PrivProto,
                $snmpV3PrivPass !== '' ? epon_encrypt($snmpV3PrivPass) : null,
            ]);
            r2(U . 'plugin/eponmanager_olts', 's', Lang::T('OLT added.'));
            exit;
        }
    }

    $totalOlts = (int) $pdo->query('SELECT COUNT(*) FROM tbl_epon_olts')->fetchColumn();
    $pg = epon_paginate($totalOlts);
    $olts = $pdo->query(
        "SELECT id, name, host, port, transport, username, model, sw_version, last_sync_at, status,
                snmp_port, snmp_version, (snmp_community_enc IS NOT NULL AND snmp_community_enc <> '') AS has_snmp_comm,
                snmp_v3_user, snmp_v3_auth_proto, snmp_v3_priv_proto
         FROM tbl_epon_olts ORDER BY id ASC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
    )->fetchAll(PDO::FETCH_ASSOC);
    $ui->assign('olts', $olts);
    epon_assign_pagination('plugin/eponmanager_olts', $pg, count($olts));
    epon_render('olts.tpl');
}

function eponmanager_onus(): void
{
    global $ui;
    $pdo = ORM::get_db();

    if (($_GET['format'] ?? '') === 'json') {
        epon_require_user_json();
        header('Content-Type: application/json; charset=utf-8');
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            echo json_encode(['ok' => true, 'items' => []]);
            exit;
        }
        $macNorm = preg_match('/^[0-9a-fA-F:.\-\s]+$/', $q) === 1 ? epon_normalize_mac($q) : '';
        $likeDesc = '%' . $q . '%';
        if ($macNorm !== '' && strlen($macNorm) >= 2 && ctype_xdigit($macNorm)) {
            $likeMac = '%' . $macNorm . '%';
            $stmt = $pdo->prepare(
                'SELECT o.id, l.name AS olt_name, o.pon, o.onu_id, o.description, o.mac, o.status, o.distance_m
                 FROM tbl_epon_onus o
                 JOIN tbl_epon_olts l ON l.id = o.olt_id
                 WHERE o.missing_since IS NULL
                   AND (o.mac_norm LIKE ? OR o.connected_macs_norm LIKE ? OR o.description LIKE ?)
                 ORDER BY l.name ASC, o.pon ASC, o.onu_id ASC
                 LIMIT 10'
            );
            $stmt->execute([$likeMac, $likeMac, $likeDesc]);
        } else {
            $stmt = $pdo->prepare(
                'SELECT o.id, l.name AS olt_name, o.pon, o.onu_id, o.description, o.mac, o.status, o.distance_m
                 FROM tbl_epon_onus o
                 JOIN tbl_epon_olts l ON l.id = o.olt_id
                 WHERE o.missing_since IS NULL AND o.description LIKE ?
                 ORDER BY l.name ASC, o.pon ASC, o.onu_id ASC
                 LIMIT 10'
            );
            $stmt->execute([$likeDesc]);
        }
        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $items[] = [
                'id' => (int) $r['id'],
                'olt_name' => (string) $r['olt_name'],
                'pon' => (int) $r['pon'],
                'onu_id' => (int) $r['onu_id'],
                'description' => (string) ($r['description'] ?? ''),
                'mac' => (string) $r['mac'],
                'status' => (string) $r['status'],
                'distance_m' => (int) $r['distance_m'],
                'url' => epon_url('plugin/eponmanager_onu', ['id' => (int) $r['id']]),
            ];
        }
        echo json_encode(['ok' => true, 'items' => $items]);
        exit;
    }

    epon_boot_ui(Lang::T('ONU Search'), 'onus');

    $q = trim((string) ($_GET['q'] ?? ''));
    $oltFilter = (int) ($_GET['olt_id'] ?? 0);
    $ponFilter = (int) ($_GET['pon'] ?? 0);
    $statusFilter = (string) ($_GET['status'] ?? '');
    $macNorm = preg_match('/^[0-9a-fA-F:.\-\s]+$/', $q) === 1 ? epon_normalize_mac($q) : '';

    $where = ['o.missing_since IS NULL'];
    $params = [];

    if ($oltFilter > 0) {
        $where[] = 'o.olt_id = ?';
        $params[] = $oltFilter;
    }
    if ($ponFilter > 0) {
        $where[] = 'o.pon = ?';
        $params[] = $ponFilter;
    }
    if ($statusFilter === 'online' || $statusFilter === 'offline') {
        $where[] = 'o.status = ?';
        $params[] = $statusFilter;
    }
    if ($q !== '') {
        if ($macNorm !== '' && strlen($macNorm) >= 2 && ctype_xdigit($macNorm)) {
            $like = '%' . $macNorm . '%';
            $where[] = '(o.mac_norm LIKE ? OR o.connected_macs_norm LIKE ? OR o.description LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = '%' . $q . '%';
        } else {
            $where[] = 'o.description LIKE ?';
            $params[] = '%' . $q . '%';
        }
    }

    $whereSql = implode(' AND ', $where);
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_epon_onus o WHERE {$whereSql}");
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();
    $pg = epon_paginate($totalRows, [
        'q' => $q !== '' ? $q : null,
        'olt_id' => $oltFilter > 0 ? $oltFilter : null,
        'pon' => $ponFilter > 0 ? $ponFilter : null,
        'status' => ($statusFilter === 'online' || $statusFilter === 'offline') ? $statusFilter : null,
    ]);

    $sql = "SELECT o.*, l.name AS olt_name, i.name AS isp_name
            FROM tbl_epon_onus o
            JOIN tbl_epon_olts l ON l.id = o.olt_id
            LEFT JOIN tbl_epon_isps i ON i.id = o.isp_id
            WHERE {$whereSql}
            ORDER BY o.olt_id ASC, o.pon ASC, o.onu_id ASC
            LIMIT {$pg['per_page']} OFFSET {$pg['offset']}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $onus = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($onus as &$row) {
        $rx = $row['rx_dbm'] === null ? null : (float) $row['rx_dbm'];
        $row['signal'] = epon_signal_meta($rx);
        $row['uptime_human'] = epon_format_uptime((int) $row['uptime_sec']);
    }
    unset($row);

    $olts = $pdo->query('SELECT id, name FROM tbl_epon_olts ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
    $ponOptions = $pdo->query(
        'SELECT DISTINCT olt_id, pon FROM tbl_epon_onus WHERE missing_since IS NULL ORDER BY olt_id ASC, pon ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $ui->assign('onus', $onus);
    $ui->assign('olts', $olts);
    $ui->assign('pon_options', $ponOptions);
    $ui->assign('q', $q);
    $ui->assign('olt_filter', $oltFilter);
    $ui->assign('pon_filter', $ponFilter);
    $ui->assign('status_filter', $statusFilter);
    epon_assign_pagination('plugin/eponmanager_onus', $pg, count($onus));
    epon_render('onu_search.tpl');
}

function eponmanager_onu(): void
{
    global $ui;
    $admin = epon_boot_ui(Lang::T('ONU Detail'), 'onus');
    $pdo = ORM::get_db();
    $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

    if ($id <= 0) {
        r2(U . 'plugin/eponmanager_onus', 'e', Lang::T('Invalid ONU ID.'));
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $onuUrl = epon_url('plugin/eponmanager_onu', ['id' => $id]);
        epon_require_post_csrf($onuUrl);
        if (!epon_can_debug($admin)) {
            r2($onuUrl, 'e', Lang::T('Your role is read-only.'));
            exit;
        }

        $action = (string) ($_POST['action'] ?? '');
        $actions = new EponOnuActions($pdo);
        $uid = (int) ($admin['id'] ?? 0);
        $uname = (string) ($admin['username'] ?? '');
        $ip = epon_client_ip();

        try {
            if ($action === 'change_vlan') {
                $res = $actions->changeVlan($id, (int) ($_POST['isp_id'] ?? 0), $uid, $uname, $ip);
                $msg = $res['ok'] ? 'VLAN updated and verified.' : ('VLAN change failed: ' . ($res['error'] ?? 'Unknown error'));
                r2($onuUrl, $res['ok'] ? 's' : 'e', $msg);
                exit;
            }
            if ($action === 'update_description') {
                $res = $actions->updateDescription($id, (string) ($_POST['description'] ?? ''), $uid, $uname, $ip);
                $msg = $res['ok'] ? 'Description updated.' : ('Update failed: ' . ($res['error'] ?? 'Unknown error'));
                r2($onuUrl, $res['ok'] ? 's' : 'e', $msg);
                exit;
            }
            if ($action === 'reboot_onu') {
                $res = $actions->rebootOnu($id, $uid, $uname, $ip);
                $msg = $res['ok'] ? 'ONU reboot command sent.' : ('Reboot failed: ' . ($res['error'] ?? 'Unknown error'));
                r2($onuUrl, $res['ok'] ? 's' : 'e', $msg);
                exit;
            }
            if ($action === 'clear_mac') {
                $res = $actions->clearOnuMac($id, $uid, $uname, $ip);
                $msg = $res['ok'] ? 'Learned MAC addresses cleared.' : ('Clear MAC failed: ' . ($res['error'] ?? 'Unknown error'));
                r2($onuUrl, $res['ok'] ? 's' : 'e', $msg);
                exit;
            }
        } catch (Throwable $e) {
            r2($onuUrl, 'e', epon_toast_text($e->getMessage()));
            exit;
        }
    }

    $onu = epon_load_onu_with_olt($pdo, $id);
    if ($onu === null) {
        r2(epon_url('plugin/eponmanager_onus'), 'e', Lang::T('ONU not found.'));
        exit;
    }

    $liveError = null;
    $offlineNotice = null;
    // Automatically pull live ONU data on GET (opening Details or clicking Refresh), saving to DB like oltman.
    if (($_GET['live'] ?? '1') !== '0') {
        try {
            $live = epon_with_lock((int) $onu['olt_id'], static function () use ($onu): array {
                $driver = epon_driver_for_olt($onu, true);
                try {
                    return $driver->fetchOnuLive((int) $onu['pon'], (int) $onu['onu_id']);
                } finally {
                    $driver->close();
                }
            });
            $statusRow = $live['status_row'] ?? null;
            $nowDt = date('Y-m-d H:i:s');

            if (!empty($live['offline'])) {
                $offlineNotice = 'ONU is offline.';
                $newDist = is_array($statusRow) ? (int) ($statusRow['distance_m'] ?? 0) : 0;
                $lastReg = is_array($statusRow) && !empty($statusRow['last_reg_at']) ? str_replace('/', '-', (string) $statusRow['last_reg_at']) : $onu['last_reg_at'];
                $lastDereg = is_array($statusRow) && !empty($statusRow['last_dereg_at']) ? str_replace('/', '-', (string) $statusRow['last_dereg_at']) : $onu['last_dereg_at'];
                $lastReason = is_array($statusRow) && !empty($statusRow['last_dereg_reason']) ? epon_utf8((string) $statusRow['last_dereg_reason']) : $onu['last_dereg_reason'];

                $pdo->prepare(
                    'UPDATE tbl_epon_onus SET
                        status = "offline",
                        distance_m = CASE WHEN ? > 0 THEN ? ELSE distance_m END,
                        uptime_sec = 0, last_reg_at = ?, last_dereg_at = ?, last_dereg_reason = ?,
                        rx_dbm = NULL, tx_dbm = NULL, temp_c = NULL, volt_v = NULL, bias_ma = NULL,
                        connected_macs = NULL, connected_macs_norm = NULL, connected_devices_json = NULL,
                        last_seen = ?
                     WHERE id = ?'
                )->execute([$newDist, $newDist, $lastReg, $lastDereg, $lastReason, $nowDt, $id]);
            } else {
                $opm = $live['opm_diag'];
                $vlan = $live['vlan'];
                $conn = $live['connected_macs'];
                $devices = $live['connected_devices'] ?? [];
                $connStr = $conn !== [] ? implode(', ', $conn) : null;
                $connNorm = $conn !== [] ? implode(',', array_map('epon_normalize_mac', $conn)) : null;
                $devicesJson = $devices !== [] ? json_encode($devices) : null;

                if (is_array($statusRow)) {
                    $pdo->prepare(
                        'UPDATE tbl_epon_onus SET
                            status = ?, distance_m = CASE WHEN ? > 0 THEN ? ELSE distance_m END,
                            uptime_sec = ?, last_reg_at = ?, last_dereg_at = ?, last_dereg_reason = ?,
                            rx_dbm = COALESCE(?, rx_dbm), tx_dbm = COALESCE(?, tx_dbm),
                            temp_c = COALESCE(?, temp_c), volt_v = COALESCE(?, volt_v), bias_ma = COALESCE(?, bias_ma),
                            vlan_mode = ?, pvid = ?, pri = ?, vlan_checked_at = ?,
                            connected_macs = ?, connected_macs_norm = ?, connected_devices_json = ?,
                            last_seen = ?
                         WHERE id = ?'
                    )->execute([
                        epon_utf8_nn((string) $statusRow['status']),
                        (int) $statusRow['distance_m'], (int) $statusRow['distance_m'],
                        (int) $statusRow['uptime_sec'],
                        !empty($statusRow['last_reg_at']) ? str_replace('/', '-', (string) $statusRow['last_reg_at']) : null,
                        !empty($statusRow['last_dereg_at']) ? str_replace('/', '-', (string) $statusRow['last_dereg_at']) : null,
                        epon_utf8($statusRow['last_dereg_reason'] ?? null),
                        $opm['rx_dbm'], $opm['tx_dbm'], $opm['temp_c'], $opm['volt_v'], $opm['bias_ma'],
                        $vlan['mode'], $vlan['pvid'], $vlan['pri'], $nowDt,
                        $connStr, $connNorm, $devicesJson,
                        $nowDt, $id,
                    ]);
                } else {
                    $pdo->prepare(
                        'UPDATE tbl_epon_onus SET
                            rx_dbm = COALESCE(?, rx_dbm), tx_dbm = COALESCE(?, tx_dbm),
                            temp_c = COALESCE(?, temp_c), volt_v = COALESCE(?, volt_v), bias_ma = COALESCE(?, bias_ma),
                            vlan_mode = ?, pvid = ?, pri = ?, vlan_checked_at = ?,
                            connected_macs = ?, connected_macs_norm = ?, connected_devices_json = ?,
                            last_seen = ?
                         WHERE id = ?'
                    )->execute([
                        $opm['rx_dbm'], $opm['tx_dbm'], $opm['temp_c'], $opm['volt_v'], $opm['bias_ma'],
                        $vlan['mode'], $vlan['pvid'], $vlan['pri'], $nowDt,
                        $connStr, $connNorm, $devicesJson,
                        $nowDt, $id,
                    ]);
                }
            }

            $onu = epon_load_onu_with_olt($pdo, $id) ?? $onu;
        } catch (Throwable $e) {
            $liveError = $e->getMessage();
        }
    }

    $rx = $onu['rx_dbm'] === null ? null : (float) $onu['rx_dbm'];
    $onu['signal'] = epon_signal_meta($rx);
    $onu['uptime_human'] = epon_format_uptime((int) $onu['uptime_sec']);

    $ispStmt = $pdo->prepare('SELECT * FROM tbl_epon_isps WHERE enabled = 1 AND (olt_id IS NULL OR olt_id = ?) ORDER BY sort ASC, id ASC');
    $ispStmt->execute([(int) $onu['olt_id']]);
    $isps = $ispStmt->fetchAll(PDO::FETCH_ASSOC);

    $vlanName = '';
    if (($onu['vlan_mode'] ?? '') === 'tag' && $onu['pvid'] !== null) {
        foreach ($isps as $ispRow) {
            if (($ispRow['mode'] ?? '') === 'tag' && (int) ($ispRow['vlan_id'] ?? 0) === (int) $onu['pvid']) {
                $vlanName = (string) $ispRow['name'];
                break;
            }
        }
    } elseif (($onu['vlan_mode'] ?? '') === 'transparent') {
        foreach ($isps as $ispRow) {
            if (($ispRow['mode'] ?? '') === 'transparent') {
                $vlanName = (string) $ispRow['name'];
                break;
            }
        }
    }

    $auditCountStmt = $pdo->prepare('SELECT COUNT(*) FROM tbl_epon_audit_log WHERE olt_id = ? AND pon = ? AND onu_id = ?');
    $auditCountStmt->execute([(int) $onu['olt_id'], (int) $onu['pon'], (int) $onu['onu_id']]);
    $auditTotal = (int) $auditCountStmt->fetchColumn();
    $pg = epon_paginate($auditTotal, ['id' => $id, 'live' => '0']);

    $auditStmt = $pdo->prepare(
        "SELECT ts, username, action, result, error, before_json, after_json
         FROM tbl_epon_audit_log
         WHERE olt_id = ? AND pon = ? AND onu_id = ?
         ORDER BY id DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
    );
    $auditStmt->execute([(int) $onu['olt_id'], (int) $onu['pon'], (int) $onu['onu_id']]);
    $history = $auditStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($history as &$h) {
        $h['detail'] = ($h['action'] ?? '') === 'change_vlan'
            ? epon_format_vlan_change($h['before_json'] ?? null, $h['after_json'] ?? null)
            : '';
    }
    unset($h);

    $connectedDevices = [];
    if (!empty($onu['connected_devices_json'])) {
        $decoded = json_decode((string) $onu['connected_devices_json'], true);
        if (is_array($decoded)) {
            $connectedDevices = $decoded;
        }
    } elseif (!empty($onu['connected_macs'])) {
        foreach (array_map('trim', explode(',', (string) $onu['connected_macs'])) as $m) {
            if ($m !== '') {
                $connectedDevices[] = ['mac' => $m, 'vlan' => null];
            }
        }
    }

    $ui->assign('onu', $onu);
    $ui->assign('isps', $isps);
    $ui->assign('vlan_name', $vlanName);
    $ui->assign('history', $history);
    $ui->assign('live_error', $liveError);
    $ui->assign('offline_notice', $offlineNotice);
    $ui->assign('connected_devices', $connectedDevices);
    epon_assign_pagination('plugin/eponmanager_onu', $pg, count($history));
    epon_render('onu_detail.tpl');
}

function eponmanager_isps(): void
{
    global $ui;
    epon_boot_ui(Lang::T('VLAN / ISP Profiles'), 'isps', true);
    $pdo = ORM::get_db();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        epon_require_post_csrf(epon_url('plugin/eponmanager_isps'));
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'sync_vlans') {
            $oltId = (int) ($_POST['olt_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM tbl_epon_olts WHERE id = ? LIMIT 1');
            $stmt->execute([$oltId]);
            $olt = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($olt)) {
                r2(U . 'plugin/eponmanager_isps', 'e', Lang::T('Select a valid OLT first.'));
                exit;
            }
            try {
                $vlans = epon_with_lock($oltId, static function () use ($olt): array {
                    $driver = epon_driver_for_olt($olt, true);
                    try {
                        return $driver->fetchVlans();
                    } finally {
                        $driver->close();
                    }
                });
            } catch (Throwable $e) {
                r2(U . 'plugin/eponmanager_isps', 'e', epon_toast_text('VLAN sync failed: ' . $e->getMessage()));
                exit;
            }

            $added = 0;
            $skipped = 0;
            $checkStmt = $pdo->prepare('SELECT id FROM tbl_epon_isps WHERE olt_id = ? AND vlan_id = ? LIMIT 1');
            $insStmt = $pdo->prepare('INSERT INTO tbl_epon_isps (olt_id, name, mode, vlan_id, pri, enabled, sort) VALUES (?, ?, ?, ?, 1, 1, 0)');
            foreach ($vlans as $v) {
                $checkStmt->execute([$oltId, $v['vlan_id']]);
                if ($checkStmt->fetchColumn() !== false) {
                    $skipped++;
                    continue;
                }
                $insStmt->execute([$oltId, $v['name'], $v['mode'], $v['vlan_id']]);
                $added++;
            }

            r2(U . 'plugin/eponmanager_isps', 's', epon_toast_text("Synced VLANs from {$olt['name']}: {$added} added, {$skipped} existing."));
            exit;
        }

        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM tbl_epon_isps WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            r2(U . 'plugin/eponmanager_isps', 's', Lang::T('Profile deleted.'));
            exit;
        }

        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $oltId = (int) ($_POST['olt_id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $mode = ($_POST['mode'] ?? '') === 'transparent' ? 'transparent' : 'tag';
            $vlanId = $mode === 'tag' ? (int) ($_POST['vlan_id'] ?? 0) : null;
            $pri = max(0, min(7, (int) ($_POST['pri'] ?? 1)));
            $enabled = isset($_POST['enabled']) ? 1 : 0;
            $sort = (int) ($_POST['sort'] ?? 0);

            if ($name === '' || ($mode === 'tag' && ($vlanId < 1 || $vlanId > 4094))) {
                r2(U . 'plugin/eponmanager_isps', 'e', Lang::T('Valid name and VLAN ID (1-4094 for Tag mode) are required.'));
                exit;
            }

            if ($id > 0) {
                $pdo->prepare('UPDATE tbl_epon_isps SET olt_id=?, name=?, mode=?, vlan_id=?, pri=?, enabled=?, sort=? WHERE id=?')
                    ->execute([$oltId > 0 ? $oltId : null, $name, $mode, $vlanId, $pri, $enabled, $sort, $id]);
                r2(U . 'plugin/eponmanager_isps', 's', Lang::T('Profile updated.'));
                exit;
            }
            $pdo->prepare('INSERT INTO tbl_epon_isps (olt_id, name, mode, vlan_id, pri, enabled, sort) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$oltId > 0 ? $oltId : null, $name, $mode, $vlanId, $pri, $enabled, $sort]);
            r2(U . 'plugin/eponmanager_isps', 's', Lang::T('Profile added.'));
            exit;
        }
    }

    $totalIsps = (int) $pdo->query('SELECT COUNT(*) FROM tbl_epon_isps')->fetchColumn();
    $pg = epon_paginate($totalIsps);
    $isps = $pdo->query(
        "SELECT i.*, l.name AS olt_name FROM tbl_epon_isps i
         LEFT JOIN tbl_epon_olts l ON l.id = i.olt_id
         ORDER BY i.sort ASC, i.id ASC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
    )->fetchAll(PDO::FETCH_ASSOC);
    $olts = $pdo->query('SELECT id, name FROM tbl_epon_olts ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);

    $ui->assign('isps', $isps);
    $ui->assign('olts', $olts);
    epon_assign_pagination('plugin/eponmanager_isps', $pg, count($isps));
    epon_render('isps.tpl');
}

function eponmanager_alerts(): void
{
    global $ui;
    $admin = epon_boot_ui(Lang::T('Alerts'), 'alerts');
    $pdo = ORM::get_db();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        epon_require_post_csrf(epon_url('plugin/eponmanager_alerts'));
        if (!epon_can_debug($admin)) {
            r2(epon_url('plugin/eponmanager_alerts'), 'e', Lang::T('Your role is read-only.'));
            exit;
        }
        $action = (string) ($_POST['action'] ?? 'resolve');
        $nowStr = date('Y-m-d H:i:s');
        $adminId = (int) ($admin['id'] ?? 0);
        if ($action === 'resolve_all') {
            $stmt = $pdo->prepare('UPDATE tbl_epon_events SET resolved_at = ?, acked_by = COALESCE(acked_by, ?), acked_at = COALESCE(acked_at, ?) WHERE resolved_at IS NULL');
            $stmt->execute([$nowStr, $adminId, $nowStr]);
            $count = $stmt->rowCount();
            r2(U . 'plugin/eponmanager_alerts', 's', "Resolved {$count} alerts.");
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('UPDATE tbl_epon_events SET resolved_at = ?, acked_by = COALESCE(acked_by, ?), acked_at = COALESCE(acked_at, ?) WHERE id = ?')
                ->execute([$nowStr, $adminId, $nowStr, $id]);
            r2(U . 'plugin/eponmanager_alerts', 's', Lang::T('Alert resolved.'));
            exit;
        }
    }

    $showAll = isset($_GET['all']) && $_GET['all'] === '1';
    $severity = (string) ($_GET['severity'] ?? '');
    if (!in_array($severity, ['critical', 'warning', 'info'], true)) {
        $severity = '';
    }

    $whereParts = [$showAll ? '1=1' : 'e.resolved_at IS NULL'];
    $params = [];
    if ($severity !== '') {
        $whereParts[] = 'e.severity = ?';
        $params[] = $severity;
    }
    $whereSql = implode(' AND ', $whereParts);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_epon_events e WHERE {$whereSql}");
    $countStmt->execute($params);
    $totalEvents = (int) $countStmt->fetchColumn();

    $pg = epon_paginate($totalEvents, [
        'all' => $showAll ? '1' : null,
        'severity' => $severity !== '' ? $severity : null,
    ]);
    $eventsStmt = $pdo->prepare(
        "SELECT e.*, l.name AS olt_name
         FROM tbl_epon_events e
         LEFT JOIN tbl_epon_olts l ON l.id = e.olt_id
         WHERE {$whereSql}
         ORDER BY e.ts DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
    );
    $eventsStmt->execute($params);
    $events = $eventsStmt->fetchAll(PDO::FETCH_ASSOC);

    $ui->assign('events', $events);
    $ui->assign('show_all', $showAll);
    $ui->assign('severity_filter', $severity);
    epon_assign_pagination('plugin/eponmanager_alerts', $pg, count($events));
    epon_render('alerts.tpl');
}

function eponmanager_logs(): void
{
    global $ui;
    epon_boot_ui(Lang::T('Sync & Audit Logs'), 'logs', true);
    $pdo = ORM::get_db();
    $view = ($_GET['view'] ?? ($_POST['view'] ?? 'audit')) === 'sync' ? 'sync' : 'audit';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $back = epon_url('plugin/eponmanager_logs', ['view' => $view]);
        epon_require_post_csrf($back);
        $action = (string) ($_POST['action'] ?? '');
        $table = $view === 'sync' ? 'tbl_epon_sync_runs' : 'tbl_epon_audit_log';
        $col = $view === 'sync' ? 'started_at' : 'ts';

        if ($action === 'prune') {
            $days = max(0, min(365, (int) ($_POST['keep_days'] ?? 30)));
            if ($days === 0) {
                $deleted = (int) $pdo->exec("DELETE FROM {$table}");
                r2($back, 's', "Cleared {$deleted} log rows.");
            } else {
                $cutoff = date('Y-m-d H:i:s', time() - ($days * 86400));
                $stmt = $pdo->prepare("DELETE FROM {$table} WHERE {$col} < ?");
                $stmt->execute([$cutoff]);
                $deleted = $stmt->rowCount();
                r2($back, 's', "Deleted {$deleted} logs older than {$days} days.");
            }
            exit;
        }
    }

    if ($view === 'sync') {
        $totalLogs = (int) $pdo->query('SELECT COUNT(*) FROM tbl_epon_sync_runs')->fetchColumn();
        $pg = epon_paginate($totalLogs, ['view' => 'sync']);
        $rows = $pdo->query(
            "SELECT r.*, l.name AS olt_name
             FROM tbl_epon_sync_runs r
             LEFT JOIN tbl_epon_olts l ON l.id = r.olt_id
             ORDER BY r.id DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
        )->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $totalLogs = (int) $pdo->query('SELECT COUNT(*) FROM tbl_epon_audit_log')->fetchColumn();
        $pg = epon_paginate($totalLogs, ['view' => 'audit']);
        $rows = $pdo->query(
            "SELECT a.*, l.name AS olt_name
             FROM tbl_epon_audit_log a
             LEFT JOIN tbl_epon_olts l ON l.id = a.olt_id
             ORDER BY a.id DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$a) {
            $summary = '';
            if (($a['action'] ?? '') === 'change_vlan') {
                $summary = epon_format_vlan_change($a['before_json'] ?? null, $a['after_json'] ?? null);
            } elseif (($a['action'] ?? '') === 'change_description') {
                $af = json_decode((string) ($a['after_json'] ?? ''), true);
                $summary = is_array($af) ? (string) ($af['description'] ?? '') : '';
            }
            $a['summary'] = $summary;
        }
        unset($a);
    }

    $ui->assign('view', $view);
    $ui->assign('rows', $rows);
    epon_assign_pagination('plugin/eponmanager_logs', $pg, count($rows));
    epon_render('logs.tpl');
}

function eponmanager_sync(): void
{
    epon_boot_ui(Lang::T('Sync OLT'), 'dashboard', true);
    $back = ($_POST['from'] ?? '') === 'settings' ? 'plugin/eponmanager_settings' : 'plugin/eponmanager';
    epon_require_post_csrf(epon_url($back));

    $oltId = (int) ($_POST['olt_id'] ?? 0);
    $pdo = ORM::get_db();
    $stmt = $pdo->prepare('SELECT * FROM tbl_epon_olts WHERE id = ? LIMIT 1');
    $stmt->execute([$oltId]);
    $olt = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($olt)) {
        r2(U . $back, 'e', Lang::T('OLT not found.'));
        exit;
    }

    $worker = new EponSyncWorker($pdo);
    $res = $worker->syncOlt($oltId, epon_driver_for_olt($olt, true));
    if (!empty($res['skipped'])) {
        r2(U . $back, 'e', epon_toast_text("Sync skipped for {$olt['name']}: {$res['error']}"));
        return;
    }
    $msg = $res['ok']
        ? "Synced {$olt['name']}: {$res['rows']} ONUs."
        : "Sync failed for {$olt['name']}: {$res['error']}";
    r2(U . $back, $res['ok'] ? 's' : 'e', epon_toast_text($msg));
}

function epon_format_rate(?int $bytesPerSec): string
{
    if ($bytesPerSec === null) {
        return '—';
    }
    $bps = $bytesPerSec * 8;
    if ($bps >= 1000000) {
        return number_format($bps / 1000000, 1) . ' Mbps';
    }
    if ($bps >= 1000) {
        return number_format($bps / 1000, 1) . ' Kbps';
    }
    return $bps . ' bps';
}

function epon_format_bytes(?int $bytes): string
{
    if ($bytes === null) {
        return '—';
    }
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function eponmanager_ports(): void
{
    global $ui;
    epon_boot_ui(Lang::T('OLT Ports'), 'ports');
    $pdo = ORM::get_db();

    $olts = $pdo->query('SELECT * FROM tbl_epon_olts ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
    $oltId = (int) ($_GET['olt_id'] ?? ($olts[0]['id'] ?? 0));
    $ports = [];
    $portsError = null;
    $selectedOlt = null;

    foreach ($olts as $o) {
        if ((int) $o['id'] === $oltId) {
            $selectedOlt = $o;
            break;
        }
    }

    if (($_GET['format'] ?? '') === 'json' && is_array($selectedOlt)) {
        header('Content-Type: application/json; charset=utf-8');
        $portName = trim((string) ($_GET['port'] ?? ''));
        try {
            $p = epon_with_lock($oltId, static function () use ($selectedOlt, $portName): ?array {
                $driver = epon_driver_for_olt($selectedOlt, true);
                try {
                    return $driver->fetchPort($portName);
                } finally {
                    $driver->close();
                }
            });
            if (!is_array($p)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Port not found.']);
                exit;
            }
            $p['rx_rate'] = epon_format_rate($p['rx_bps'] ?? null);
            $p['tx_rate'] = epon_format_rate($p['tx_bps'] ?? null);
            $p['rx_total'] = epon_format_bytes($p['rx_bytes'] ?? null);
            $p['tx_total'] = epon_format_bytes($p['tx_bytes'] ?? null);
            $p['errors_total'] = (int) ($p['input_errors'] ?? 0) + (int) ($p['output_errors'] ?? 0) + (int) ($p['crc_errors'] ?? 0);
            epon_check_ports_alerts($pdo, $oltId, (string) $selectedOlt['name'], [$p], date('Y-m-d H:i:s'));
            echo json_encode(['ok' => true, 'port' => $p]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    if (is_array($selectedOlt)) {
        try {
            $rawPorts = epon_with_lock($oltId, static function () use ($selectedOlt): array {
                $driver = epon_driver_for_olt($selectedOlt, true);
                try {
                    return $driver->fetchPorts();
                } finally {
                    $driver->close();
                }
            });
            epon_check_ports_alerts($pdo, $oltId, (string) $selectedOlt['name'], $rawPorts, date('Y-m-d H:i:s'));
            foreach ($rawPorts as $p) {
                $p['rx_rate'] = epon_format_rate($p['rx_bps'] ?? null);
                $p['tx_rate'] = epon_format_rate($p['tx_bps'] ?? null);
                $p['rx_total'] = epon_format_bytes($p['rx_bytes'] ?? null);
                $p['tx_total'] = epon_format_bytes($p['tx_bytes'] ?? null);
                $p['errors_total'] = (int) ($p['input_errors'] ?? 0) + (int) ($p['output_errors'] ?? 0) + (int) ($p['crc_errors'] ?? 0);
                $ports[] = $p;
            }
        } catch (Throwable $e) {
            $portsError = $e->getMessage();
        }
    }

    $ui->assign('olts', $olts);
    $ui->assign('olt_filter', $oltId);
    $ui->assign('selected_olt', $selectedOlt);
    $ui->assign('ports', $ports);
    $ui->assign('ports_error', $portsError);
    epon_render('ports.tpl');
}

function eponmanager_history(): void
{
    global $ui;
    epon_boot_ui(Lang::T('Traffic History'), 'history', true);
    $pdo = ORM::get_db();

    $olts = $pdo->query('SELECT * FROM tbl_epon_olts ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
    $oltId = (int) ($_GET['olt_id'] ?? 0);
    $selectedOlt = null;
    foreach ($olts as $o) {
        if ((int) $o['id'] === $oltId) {
            $selectedOlt = $o;
            break;
        }
    }
    if ($selectedOlt === null && $olts !== []) {
        $selectedOlt = $olts[0];
        $oltId = (int) $selectedOlt['id'];
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'poll' && is_array($selectedOlt)) {
        epon_require_post_csrf(epon_url('plugin/eponmanager_history', ['olt_id' => $oltId]));
        $res = epon_poll_port_history($pdo, $selectedOlt, date('Y-m-d H:i:s'));
        if ($res['ok']) {
            $srcLabel = epon_format_source($res['source']);
            r2(
                epon_url('plugin/eponmanager_history', ['olt_id' => $oltId]),
                's',
                epon_toast_text("Recorded {$res['count']} ports via {$srcLabel}.")
            );
        } else {
            r2(
                epon_url('plugin/eponmanager_history', ['olt_id' => $oltId]),
                'e',
                epon_toast_text('Poll failed: ' . (string) $res['error'])
            );
        }
        exit;
    }

    $range = (string) ($_GET['range'] ?? '24h');
    $rangeHours = match ($range) {
        '7d' => 168,
        '30d' => 720,
        default => 24,
    };
    if (!in_array($range, ['24h', '7d', '30d'], true)) {
        $range = '24h';
    }

    $ports = [];
    $portName = trim((string) ($_GET['port'] ?? ''));
    $points = [];
    $recentRows = [];
    $stats = [
        'avg_rx' => '—',
        'peak_rx' => '—',
        'avg_tx' => '—',
        'peak_tx' => '—',
        'source' => '—',
        'count' => 0,
    ];

    if ($oltId > 0) {
        $pStmt = $pdo->prepare('SELECT DISTINCT port_name FROM tbl_epon_port_history WHERE olt_id = ? ORDER BY port_name ASC');
        $pStmt->execute([$oltId]);
        $ports = $pStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        if ($ports !== [] && !in_array($portName, $ports, true)) {
            $portName = (string) $ports[0];
        }

        if ($portName !== '') {
            $since = date('Y-m-d H:i:s', time() - ($rangeHours * 3600));
            $hStmt = $pdo->prepare(
                'SELECT recorded_at, rx_bps, tx_bps, rx_bytes, tx_bytes, source
                 FROM tbl_epon_port_history
                 WHERE olt_id = ? AND port_name = ? AND recorded_at >= ?
                 ORDER BY recorded_at DESC
                 LIMIT 600'
            );
            $hStmt->execute([$oltId, $portName, $since]);
            $rows = array_reverse($hStmt->fetchAll(PDO::FETCH_ASSOC));

            $rxVals = [];
            $txVals = [];
            foreach ($rows as $r) {
                $rx = $r['rx_bps'] !== null ? (int) $r['rx_bps'] : null;
                $tx = $r['tx_bps'] !== null ? (int) $r['tx_bps'] : null;
                if ($rx !== null) {
                    $rxVals[] = $rx;
                }
                if ($tx !== null) {
                    $txVals[] = $tx;
                }
                $points[] = [
                    'ts' => (string) $r['recorded_at'],
                    'label' => $range === '24h' ? substr((string) $r['recorded_at'], 11, 5) : substr((string) $r['recorded_at'], 5, 11),
                    'rx_bps' => $rx,
                    'tx_bps' => $tx,
                    'rx_fmt' => epon_format_rate($rx),
                    'tx_fmt' => epon_format_rate($tx),
                ];
            }

            if ($rows !== []) {
                $lastRow = $rows[count($rows) - 1];
                $stats['source'] = epon_format_source((string) $lastRow['source']);
                $stats['count'] = count($rows);
            }
            if ($rxVals !== []) {
                $stats['avg_rx'] = epon_format_rate((int) round(array_sum($rxVals) / count($rxVals)));
                $stats['peak_rx'] = epon_format_rate(max($rxVals));
            }
            if ($txVals !== []) {
                $stats['avg_tx'] = epon_format_rate((int) round(array_sum($txVals) / count($txVals)));
                $stats['peak_tx'] = epon_format_rate(max($txVals));
            }

            $recentRaw = array_slice(array_reverse($rows), 0, 15);
            foreach ($recentRaw as $r) {
                $recentRows[] = [
                    'recorded_at' => (string) $r['recorded_at'],
                    'rx_rate' => epon_format_rate($r['rx_bps'] !== null ? (int) $r['rx_bps'] : null),
                    'tx_rate' => epon_format_rate($r['tx_bps'] !== null ? (int) $r['tx_bps'] : null),
                    'rx_total' => epon_format_bytes($r['rx_bytes'] !== null ? (int) $r['rx_bytes'] : null),
                    'tx_total' => epon_format_bytes($r['tx_bytes'] !== null ? (int) $r['tx_bytes'] : null),
                    'source' => epon_format_source((string) $r['source']),
                ];
            }
        }
    }

    $ui->assign('olts', $olts);
    $ui->assign('olt_id', $oltId);
    $ui->assign('ports', $ports);
    $ui->assign('port_name', $portName);
    $ui->assign('range', $range);
    $ui->assign('stats', $stats);
    $ui->assign('points_json', json_encode($points, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
    $ui->assign('recent_rows', $recentRows);
    epon_render('history.tpl');
}

function eponmanager_settings(): void
{
    global $ui, $config;
    epon_boot_ui(Lang::T('EPON Settings'), 'settings', true);
    $pdo = ORM::get_db();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        epon_require_post_csrf(epon_url('plugin/eponmanager_settings'));
        if (($_POST['action'] ?? '') === 'save_retention') {
            $auditDays = max(0, min(365, (int) ($_POST['audit_keep_days'] ?? 30)));
            $syncDays = max(0, min(365, (int) ($_POST['sync_keep_days'] ?? 30)));
            $historyDays = max(0, min(365, (int) ($_POST['history_keep_days'] ?? 30)));
            epon_set_config('epon_audit_keep_days', (string) $auditDays);
            epon_set_config('epon_sync_keep_days', (string) $syncDays);
            epon_set_config('epon_history_keep_days', (string) $historyDays);
            $config['epon_audit_keep_days'] = (string) $auditDays;
            $config['epon_sync_keep_days'] = (string) $syncDays;
            $config['epon_history_keep_days'] = (string) $historyDays;
            r2(epon_url('plugin/eponmanager_settings'), 's', Lang::T('Saved.'));
            exit;
        }
    }

    $ui->assign('audit_keep_days', (int) ($config['epon_audit_keep_days'] ?? 30));
    $ui->assign('sync_keep_days', (int) ($config['epon_sync_keep_days'] ?? 30));
    $ui->assign('history_keep_days', (int) ($config['epon_history_keep_days'] ?? 30));

    $olts = $pdo->query(
        'SELECT id, name, model, status, last_sync_at FROM tbl_epon_olts ORDER BY id ASC'
    )->fetchAll(PDO::FETCH_ASSOC);

    $latestSync = null;
    foreach ($olts as &$olt) {
        $olt['last_sync_ago'] = epon_time_ago($olt['last_sync_at'] ?? null);
        if (!empty($olt['last_sync_at']) && ($latestSync === null || strcmp((string) $olt['last_sync_at'], $latestSync) > 0)) {
            $latestSync = (string) $olt['last_sync_at'];
        }
    }
    unset($olt);

    $ui->assign('olts', $olts);
    $ui->assign('latest_sync_at', $latestSync);
    $ui->assign('latest_sync_ago', epon_time_ago($latestSync));
    $ui->assign('update_info', epon_check_update(false));
    $ui->assign('db_version', EPON_DB_VERSION);
    $ui->assign('cron_script', __FILE__ . ' --cron');
    epon_render('settings.tpl');
}

function eponmanager_update_check(): void
{
    epon_boot_ui(Lang::T('Update Check'), 'settings', true);
    $info = epon_check_update(true);
    if (!$info['ok']) {
        r2(epon_url('plugin/eponmanager_settings'), 'e', epon_toast_text("Could not check for updates: {$info['error']}"));
        return;
    }
    $msg = $info['available']
        ? "Update available: v{$info['latest']} (current v{$info['current']})."
        : "EPONManager is up to date (v{$info['current']}).";
    r2(epon_url('plugin/eponmanager_settings'), 's', $msg);
}

// ============================================================================
// Registration & CLI Cron Entry Point
// ============================================================================

if (function_exists('register_menu')) {
    register_menu(
        'EPON Manager',
        true,
        'eponmanager',
        'AFTER_MESSAGE',
        'ion ion-network',
        '',
        'info',
        ['SuperAdmin', 'Admin', 'Support', 'Report']
    );

    $eponRoutes = [
        'eponmanager_olts',
        'eponmanager_onus',
        'eponmanager_onu',
        'eponmanager_isps',
        'eponmanager_ports',
        'eponmanager_history',
        'eponmanager_alerts',
        'eponmanager_logs',
        'eponmanager_sync',
        'eponmanager_update_check',
        'eponmanager_settings',
    ];
    foreach ($eponRoutes as $fn) {
        register_menu('', true, $fn, '', '', '', '', ['SuperAdmin', 'Admin', 'Support', 'Report']);
    }
}

if (PHP_SAPI !== 'cli' && class_exists('ORM')) {
    epon_migrate_schema();
}

// Run scheduled sync directly: php /path/to/phpnuxbill/system/plugin/eponmanager.php --cron
if (PHP_SAPI === 'cli' && in_array('--cron', $argv ?? [], true) && realpath($argv[0] ?? '') === __FILE__) {
    $root = dirname(__DIR__, 2);
    if (!class_exists('ORM')) {
        // Load config + ORM directly instead of init.php because Legacy's init.php uses include()
        // on system/plugin/*.php, which would re-compile this file and trigger Cannot redeclare.
        if (!is_file($root . '/config.php') || !is_file($root . '/system/orm.php')) {
            fwrite(STDERR, "Could not locate PHPNuxBill config.php / system/orm.php at {$root}\n");
            exit(1);
        }
        require_once $root . '/config.php';
        require_once $root . '/system/orm.php';
        $dbPass = $db_pass ?? ($db_password ?? '');
        ORM::configure("mysql:host={$db_host};dbname={$db_name}");
        ORM::configure('username', $db_user);
        ORM::configure('password', $dbPass);
        ORM::configure('return_result_sets', true);
        ORM::configure('driver_options', [
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8',
        ]);
        global $config;
        $config = is_array($config ?? null) ? $config : [];
        foreach (ORM::for_table('tbl_appconfig')->find_many() as $row) {
            $config[$row['setting']] = $row['value'];
        }
        if (!empty($config['timezone'])) {
            date_default_timezone_set((string) $config['timezone']);
        }
    }

    epon_migrate_schema();

    $pdo = ORM::get_db();
    $worker = new EponSyncWorker($pdo);
    $olts = $pdo->query('SELECT * FROM tbl_epon_olts ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);

    if ($olts === []) {
        echo '[' . date('Y-m-d H:i:s') . "] No OLTs configured.\n";
        exit(0);
    }

    $exitCode = 0;
    foreach ($olts as $olt) {
        $oltId = (int) $olt['id'];
        $name = (string) $olt['name'];
        $driver = epon_driver_for_olt($olt, true);
        $res = $worker->syncOlt($oltId, $driver);
        if (!empty($res['skipped'])) {
            echo '[' . date('Y-m-d H:i:s') . "] [SKIP] OLT #{$oltId} ({$name}): {$res['error']}\n";
            continue;
        }
        $status = $res['ok'] ? 'OK' : 'ERR';
        $detail = $res['ok'] ? "{$res['rows']} ONUs" : (string) $res['error'];
        echo '[' . date('Y-m-d H:i:s') . "] [{$status}] OLT #{$oltId} ({$name}): {$detail}\n";
        if (!$res['ok']) {
            $exitCode = 1;
        }

        // Poll physical port traffic counters (SNMPv3 -> SNMPv2c/v1 -> Telnet).
        $hist = epon_poll_port_history($pdo, $olt, date('Y-m-d H:i:s'));
        if ($hist['ok']) {
            echo '[' . date('Y-m-d H:i:s') . "] [HIST] OLT #{$oltId} ({$name}): {$hist['count']} ports via {$hist['source']}\n";
        } else {
            echo '[' . date('Y-m-d H:i:s') . "] [HIST-ERR] OLT #{$oltId} ({$name}): {$hist['error']}\n";
        }
    }

    // Auto-prune logs & traffic history using Settings -> Keep Logs.
    $auditDays = (int) ($config['epon_audit_keep_days'] ?? 30);
    if ($auditDays > 0) {
        $stmt = $pdo->prepare('DELETE FROM tbl_epon_audit_log WHERE ts < ?');
        $stmt->execute([date('Y-m-d H:i:s', time() - ($auditDays * 86400))]);
    }
    $syncDays = (int) ($config['epon_sync_keep_days'] ?? 30);
    if ($syncDays > 0) {
        $stmt = $pdo->prepare('DELETE FROM tbl_epon_sync_runs WHERE started_at < ?');
        $stmt->execute([date('Y-m-d H:i:s', time() - ($syncDays * 86400))]);
    }
    $historyDays = (int) ($config['epon_history_keep_days'] ?? 30);
    if ($historyDays > 0) {
        $stmt = $pdo->prepare('DELETE FROM tbl_epon_port_history WHERE recorded_at < ?');
        $stmt->execute([date('Y-m-d H:i:s', time() - ($historyDays * 86400))]);
    }

    exit($exitCode);
}
