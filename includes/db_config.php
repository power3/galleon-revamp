<?php
require_once(__DIR__ . "/../cms/config.php");

$db_hostname = getenv('DEV_DB_HOSTNAME') ?: DB_HOSTNAME;
$db_username = getenv('DEV_DB_USERNAME') ?: DB_USERNAME;
$db_password = getenv('DEV_DB_PASSWORD') ?: DB_PASSWORD;
$db_database = getenv('DEV_DB_DATABASE') ?: DB_DATABASE;
$db_port = (int)(getenv('DEV_DB_PORT') ?: DB_PORT);

// PHP 8.1+ throws on a failed connection; log the detail and show the visitor none of it.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Query errors later in the request must not print SQL or file paths either.
set_exception_handler(function($e) {
	error_log($e);

	if(!headers_sent()) {
		http_response_code(503);
	}

	echo 'The site is temporarily unavailable.';
});

try {
	$db = new mysqli($db_hostname, $db_username, $db_password, $db_database, $db_port);
	$db->set_charset("utf8");
} catch(mysqli_sql_exception $e) {
	error_log('Database connection failed: ' . $e->getMessage());
	http_response_code(503);
	exit('The site is temporarily unavailable.');
}

?>
