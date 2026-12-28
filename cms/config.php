<?php
// DEVELOPMENT URL
$dev_scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$dev_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$dev_base = getenv('DEV_CMS_BASE_URL') ? rtrim(getenv('DEV_CMS_BASE_URL'), '/') . '/' : $dev_scheme . '://' . $dev_host . '/dev/cms/';

define('HTTP_SERVER', $dev_base);
define('HTTPS_SERVER', $dev_base);

// DIR
define('DIR_APPLICATION', '/Volumes/KTW02/source/galleon/dev/cms/catalog/');
define('DIR_SYSTEM', '/Volumes/KTW02/source/galleon/dev/cms/system/');
define('DIR_IMAGE', '/Volumes/KTW02/source/galleon/dev/cms/image/');
define('DIR_STORAGE', '/Volumes/KTW02/source/galleon/dev/storage/');
define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
define('DIR_TEMPLATE', DIR_APPLICATION . 'view/theme/');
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
