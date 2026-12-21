<?php

if (!defined('EPON_MANAGER_VERSION')) {
    require_once __DIR__ . '/eponmanager.php';
}

epon_migrate_schema(true);
