<?php
// DEVELOPMENT URL
$dev_scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$dev_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$dev_store = getenv('DEV_CMS_BASE_URL') ? rtrim(getenv('DEV_CMS_BASE_URL'), '/') . '/' : $dev_scheme . '://' . $dev_host . '/dev/cms/';
$dev_admin = getenv('DEV_CMS_ADMIN_URL') ? rtrim(getenv('DEV_CMS_ADMIN_URL'), '/') . '/' : $dev_store . 'admin/';

define('HTTP_SERVER', $dev_admin);
define('HTTP_CATALOG', $dev_store);
define('HTTPS_SERVER', $dev_admin);
define('HTTPS_CATALOG', $dev_store);

// DIR
define('DIR_APPLICATION', dirname(__DIR__) . '/admin/');
define('DIR_SYSTEM', dirname(__DIR__) . '/system/');
define('DIR_IMAGE', dirname(__DIR__) . '/image/');
define('DIR_STORAGE', dirname(__DIR__, 2) . '/storage/');
define('DIR_CATALOG', dirname(__DIR__) . '/catalog/');
define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
define('DIR_TEMPLATE', DIR_APPLICATION . 'view/template/');
define('DIR_CONFIG', DIR_SYSTEM . 'config/');
define('DIR_CACHE', DIR_STORAGE . 'cache/');
define('DIR_DOWNLOAD', DIR_STORAGE . 'download/');
define('DIR_LOGS', DIR_STORAGE . 'logs/');
define('DIR_MODIFICATION', DIR_STORAGE . 'modification/');
define('DIR_SESSION', DIR_STORAGE . 'session/');
define('DIR_UPLOAD', DIR_STORAGE . 'upload/');

// DB
define('DB_DRIVER', 'mysqli');
define('DB_HOSTNAME', getenv('DEV_DB_HOSTNAME') ?: '127.0.0.1');
define('DB_USERNAME', getenv('DEV_DB_USERNAME') ?: 'root');
define('DB_PASSWORD', getenv('DEV_DB_PASSWORD') ?: '');
define('DB_DATABASE', getenv('DEV_DB_DATABASE') ?: 'galleon_dev');
define('DB_PORT', getenv('DEV_DB_PORT') ?: '3306');
define('DB_PREFIX', getenv('DEV_DB_PREFIX') ?: 'oc_');
