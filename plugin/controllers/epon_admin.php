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
    $ui->assign('epon_update', epon_is_admin($admin) ? epon_check_update(false) : null);

    $cssPath = EPON_PLUGIN_DIR . '/assets/epon.css';
    $cssVer = is_file($cssPath) ? (string) filemtime($cssPath) : EPON_MANAGER_VERSION;
    $relDir = basename(EPON_PLUGIN_DIR) === 'plugin' ? '' : basename(EPON_PLUGIN_DIR) . '/';
    $cssUrl = rtrim(APP_URL, '/') . '/system/plugin/' . $relDir . 'assets/epon.css?v=' . $cssVer;
    $ui->assign('epon_css_url', $cssUrl);
    $ui->assign('epon_cron_cmd', '*/5 * * * * php ' . EPON_PLUGIN_DIR . '/includes/epon_cron.php >> /var/log/epon_sync.log 2>&1');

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

    $recentEvents = $pdo->query(
        'SELECT e.*, l.name AS olt_name
         FROM tbl_epon_events e
         LEFT JOIN tbl_epon_olts l ON l.id = e.olt_id
         WHERE e.resolved_at IS NULL
         ORDER BY e.ts DESC LIMIT 8'
    )->fetchAll(PDO::FETCH_ASSOC);

    $ui->assign('stats', $stats);
    $ui->assign('olts', $olts);
    $ui->assign('recent_events', $recentEvents);
    epon_render('dashboard.tpl');
}

function eponmanager_olts(): void
{
    global $ui;
    epon_boot_ui(Lang::T('OLT Devices'), 'olts', true);
    $pdo = ORM::get_db();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        epon_require_post_csrf(epon_url('plugin/eponmanager_olts'));
        $action = (string) ($_POST['action'] ?? '');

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
                r2(U . 'plugin/eponmanager_olts', 's', "Connected: {$info['model']} ({$info['sw_version']})");
                exit;
            } catch (Throwable $e) {
                r2(U . 'plugin/eponmanager_olts', 'e', 'Connection failed: ' . $e->getMessage());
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
            $model = trim((string) ($_POST['model'] ?? ''));

            if ($name === '' || $host === '' || $username === '') {
                r2(U . 'plugin/eponmanager_olts', 'e', Lang::T('Name, host, and username are required.'));
                exit;
            }

            if ($id > 0) {
                if ($password !== '') {
                    $pdo->prepare('UPDATE tbl_epon_olts SET name=?, host=?, port=?, username=?, password_enc=?, model=? WHERE id=?')
                        ->execute([$name, $host, $port, $username, epon_encrypt($password), $model !== '' ? $model : null, $id]);
                } else {
                    $pdo->prepare('UPDATE tbl_epon_olts SET name=?, host=?, port=?, username=?, model=? WHERE id=?')
                        ->execute([$name, $host, $port, $username, $model !== '' ? $model : null, $id]);
                }
                if ($enablePass !== '') {
                    $pdo->prepare('UPDATE tbl_epon_olts SET enable_enc=? WHERE id=?')
                        ->execute([epon_encrypt($enablePass), $id]);
                }
                r2(U . 'plugin/eponmanager_olts', 's', Lang::T('OLT updated.'));
                exit;
            }

            if ($password === '') {
                r2(U . 'plugin/eponmanager_olts', 'e', Lang::T('Password is required for a new OLT.'));
                exit;
            }
            $pdo->prepare('INSERT INTO tbl_epon_olts (name, host, port, transport, username, password_enc, enable_enc, model) VALUES (?, ?, ?, "telnet", ?, ?, ?, ?)')
                ->execute([$name, $host, $port, $username, epon_encrypt($password), $enablePass !== '' ? epon_encrypt($enablePass) : null, $model !== '' ? $model : null]);
            r2(U . 'plugin/eponmanager_olts', 's', Lang::T('OLT added.'));
            exit;
        }
    }

    $olts = $pdo->query('SELECT id, name, host, port, transport, username, model, sw_version, last_sync_at, status FROM tbl_epon_olts ORDER BY id ASC')
        ->fetchAll(PDO::FETCH_ASSOC);
    $ui->assign('olts', $olts);
    epon_render('olts.tpl');
}

function eponmanager_onus(): void
{
    global $ui;
    epon_boot_ui(Lang::T('ONU Search'), 'onus');
    $pdo = ORM::get_db();

    $q = trim((string) ($_GET['q'] ?? ''));
    $oltFilter = (int) ($_GET['olt_id'] ?? 0);
    $statusFilter = (string) ($_GET['status'] ?? '');
    $macNorm = epon_normalize_mac($q);

    $where = ['o.missing_since IS NULL'];
    $params = [];

    if ($oltFilter > 0) {
        $where[] = 'o.olt_id = ?';
        $params[] = $oltFilter;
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

    $sql = 'SELECT o.*, l.name AS olt_name, i.name AS isp_name
            FROM tbl_epon_onus o
            JOIN tbl_epon_olts l ON l.id = o.olt_id
            LEFT JOIN tbl_epon_isps i ON i.id = o.isp_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY o.olt_id ASC, o.pon ASC, o.onu_id ASC
            LIMIT 200';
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
    $ui->assign('onus', $onus);
    $ui->assign('olts', $olts);
    $ui->assign('q', $q);
    $ui->assign('olt_filter', $oltFilter);
    $ui->assign('status_filter', $statusFilter);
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
            r2($onuUrl, 'e', $e->getMessage());
            exit;
        }
    }

    $stmt = $pdo->prepare(
        'SELECT o.*, l.name AS olt_name, l.host, l.port, l.transport, l.username, l.password_enc, l.enable_enc, l.model AS olt_model
         FROM tbl_epon_onus o
         JOIN tbl_epon_olts l ON l.id = o.olt_id
         WHERE o.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $onu = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($onu)) {
        r2(U . 'plugin/eponmanager_onus', 'e', Lang::T('ONU not found.'));
        exit;
    }

    $liveError = null;
    if (isset($_GET['refresh']) && $_GET['refresh'] === '1') {
        try {
            $live = epon_with_lock((int) $onu['olt_id'], static function () use ($onu): array {
                $driver = epon_driver_for_olt($onu, true);
                try {
                    return $driver->fetchOnuLive((int) $onu['pon'], (int) $onu['onu_id']);
                } finally {
                    $driver->close();
                }
            });
            $opm = $live['opm_diag'];
            $vlan = $live['vlan'];
            $conn = $live['connected_macs'];
            $connStr = $conn !== [] ? implode(', ', $conn) : null;
            $connNorm = $conn !== [] ? implode(',', array_map('epon_normalize_mac', $conn)) : null;

            $pdo->prepare(
                'UPDATE tbl_epon_onus SET
                    rx_dbm = COALESCE(?, rx_dbm), tx_dbm = COALESCE(?, tx_dbm),
                    temp_c = COALESCE(?, temp_c), volt_v = COALESCE(?, volt_v), bias_ma = COALESCE(?, bias_ma),
                    vlan_mode = ?, pvid = ?, pri = ?, vlan_checked_at = ?,
                    connected_macs = ?, connected_macs_norm = ?
                 WHERE id = ?'
            )->execute([
                $opm['rx_dbm'], $opm['tx_dbm'], $opm['temp_c'], $opm['volt_v'], $opm['bias_ma'],
                $vlan['mode'], $vlan['pvid'], $vlan['pri'], date('Y-m-d H:i:s'),
                $connStr, $connNorm, $id,
            ]);

            $stmt->execute([$id]);
            $onu = $stmt->fetch(PDO::FETCH_ASSOC);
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

    $auditStmt = $pdo->prepare('SELECT ts, username, action, result, error FROM tbl_epon_audit_log WHERE olt_id = ? AND pon = ? AND onu_id = ? ORDER BY id DESC LIMIT 10');
    $auditStmt->execute([(int) $onu['olt_id'], (int) $onu['pon'], (int) $onu['onu_id']]);
    $history = $auditStmt->fetchAll(PDO::FETCH_ASSOC);

    $ui->assign('onu', $onu);
    $ui->assign('isps', $isps);
    $ui->assign('history', $history);
    $ui->assign('live_error', $liveError);
    $ui->assign('connected_list', $onu['connected_macs'] ? array_map('trim', explode(',', (string) $onu['connected_macs'])) : []);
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

    $isps = $pdo->query(
        'SELECT i.*, l.name AS olt_name FROM tbl_epon_isps i LEFT JOIN tbl_epon_olts l ON l.id = i.olt_id ORDER BY i.sort ASC, i.id ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $olts = $pdo->query('SELECT id, name FROM tbl_epon_olts ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);

    $ui->assign('isps', $isps);
    $ui->assign('olts', $olts);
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
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('UPDATE tbl_epon_events SET acked_by = ?, acked_at = ? WHERE id = ?')
                ->execute([(int) ($admin['id'] ?? 0), date('Y-m-d H:i:s'), $id]);
            r2(U . 'plugin/eponmanager_alerts', 's', Lang::T('Alert acknowledged.'));
            exit;
        }
    }

    $showAll = isset($_GET['all']) && $_GET['all'] === '1';
    $where = $showAll ? '1=1' : 'e.resolved_at IS NULL';
    $events = $pdo->query(
        "SELECT e.*, l.name AS olt_name
         FROM tbl_epon_events e
         LEFT JOIN tbl_epon_olts l ON l.id = e.olt_id
         WHERE {$where}
         ORDER BY e.ts DESC LIMIT 200"
    )->fetchAll(PDO::FETCH_ASSOC);

    $ui->assign('events', $events);
    $ui->assign('show_all', $showAll);
    epon_render('alerts.tpl');
}

function eponmanager_logs(): void
{
    global $ui;
    epon_boot_ui(Lang::T('Sync & Audit Logs'), 'logs', true);
    $pdo = ORM::get_db();
    $view = ($_GET['view'] ?? 'audit') === 'sync' ? 'sync' : 'audit';

    if ($view === 'sync') {
        $rows = $pdo->query(
            'SELECT r.*, l.name AS olt_name
             FROM tbl_epon_sync_runs r
             LEFT JOIN tbl_epon_olts l ON l.id = r.olt_id
             ORDER BY r.id DESC LIMIT 100'
        )->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $rows = $pdo->query(
            'SELECT a.*, l.name AS olt_name
             FROM tbl_epon_audit_log a
             LEFT JOIN tbl_epon_olts l ON l.id = a.olt_id
             ORDER BY a.id DESC LIMIT 100'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    $ui->assign('view', $view);
    $ui->assign('rows', $rows);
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
        r2(U . $back, 'e', "Sync skipped for {$olt['name']}: {$res['error']}");
        return;
    }
    $msg = $res['ok']
        ? "Synced {$olt['name']}: {$res['rows']} ONUs."
        : "Sync failed for {$olt['name']}: {$res['error']}";
    r2(U . $back, $res['ok'] ? 's' : 'e', $msg);
}

function eponmanager_settings(): void
{
    global $ui;
    epon_boot_ui(Lang::T('EPON Settings'), 'settings', true);
    $pdo = ORM::get_db();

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
    $ui->assign('cron_script', EPON_PLUGIN_DIR . '/includes/epon_cron.php');
    epon_render('settings.tpl');
}

function eponmanager_update_check(): void
{
    epon_boot_ui(Lang::T('Update Check'), 'settings', true);
    $info = epon_check_update(true);
    if (!$info['ok']) {
        r2(epon_url('plugin/eponmanager_settings'), 'e', "Could not check for updates: {$info['error']}");
        return;
    }
    $msg = $info['available']
        ? "Update available: v{$info['latest']} (current v{$info['current']})."
        : "EPONManager is up to date (v{$info['current']}).";
    r2(epon_url('plugin/eponmanager_settings'), 's', $msg);
}
