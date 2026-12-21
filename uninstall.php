<?php

if (!defined('EPON_MANAGER_VERSION')) {
    require_once __DIR__ . '/eponmanager.php';
}

$db = ORM::get_db();
foreach ([
    'tbl_epon_onu_alert_state',
    'tbl_epon_onu_metrics',
    'tbl_epon_events',
    'tbl_epon_sync_runs',
    'tbl_epon_audit_log',
    'tbl_epon_onus',
    'tbl_epon_isps',
    'tbl_epon_olts',
] as $table) {
    $db->exec("DROP TABLE IF EXISTS `{$table}`");
}

ORM::for_table('tbl_appconfig')->where_like('setting', 'epon_%')->delete_many();
