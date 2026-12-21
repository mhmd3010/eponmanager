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

define('EPON_MANAGER_VERSION', '1.1.0');
define('EPON_DB_VERSION', 1);
define(
    'EPON_PLUGIN_DIR',
    is_dir(__DIR__ . '/eponmanager') ? __DIR__ . '/eponmanager' : __DIR__
);
define('EPON_GITHUB_REPO', 'mhmd3010/eponmanager');
define('EPON_UPDATE_URL', 'https://raw.githubusercontent.com/' . EPON_GITHUB_REPO . '/master/plugin/plugin.json');

require_once EPON_PLUGIN_DIR . '/includes/epon_core.php';
require_once EPON_PLUGIN_DIR . '/includes/epon_transport.php';
require_once EPON_PLUGIN_DIR . '/includes/epon_drivers.php';
require_once EPON_PLUGIN_DIR . '/includes/epon_engine.php';
require_once EPON_PLUGIN_DIR . '/controllers/epon_admin.php';

// Ultimate registers menus/routes from plugin.json; only register in PHP on Legacy.
if (!function_exists('register_route') && function_exists('register_menu')) {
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
}

$eponRoutes = [
    'eponmanager_olts',
    'eponmanager_onus',
    'eponmanager_onu',
    'eponmanager_isps',
    'eponmanager_alerts',
    'eponmanager_logs',
    'eponmanager_sync',
    'eponmanager_update_check',
    'eponmanager_settings',
];
foreach ($eponRoutes as $fn) {
    if (function_exists('register_route')) {
        register_route($fn, 'admin');
    } elseif (function_exists('register_menu')) {
        register_menu('', true, $fn, '', '', '', '', ['SuperAdmin', 'Admin', 'Support', 'Report']);
    }
}

if (PHP_SAPI !== 'cli' && class_exists('ORM')) {
    epon_migrate_schema();
}
