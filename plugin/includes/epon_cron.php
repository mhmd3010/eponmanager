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
 *
 *  CLI sync worker. Example cron (every 5 min):
 *  Legacy flat:     0,5,10,15,20,25,30,35,40,45,50,55 * * * * php /path/to/phpnuxbill/system/plugin/includes/epon_cron.php >> /var/log/epon_sync.log 2>&1
 *  Ultimate folder: 0,5,10,15,20,25,30,35,40,45,50,55 * * * * php /path/to/phpnuxbill/system/plugin/eponmanager/includes/epon_cron.php >> /var/log/epon_sync.log 2>&1
 **/

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = is_file(dirname(__DIR__, 4) . '/init.php') ? dirname(__DIR__, 4) : dirname(__DIR__, 3);
if (!file_exists($root . '/init.php')) {
    fwrite(STDERR, "Could not locate PHPNuxBill init.php at {$root}/init.php\n");
    exit(1);
}

require_once $root . '/init.php';
if (!defined('EPON_MANAGER_VERSION')) {
    require_once dirname(__DIR__) . '/eponmanager.php';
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
}

exit($exitCode);
