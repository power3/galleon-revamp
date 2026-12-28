<?php
require_once(__DIR__ . "/../cms/config.php");

$db_hostname = getenv('DEV_DB_HOSTNAME') ?: DB_HOSTNAME;
$db_username = getenv('DEV_DB_USERNAME') ?: DB_USERNAME;
$db_password = getenv('DEV_DB_PASSWORD') ?: DB_PASSWORD;
$db_database = getenv('DEV_DB_DATABASE') ?: DB_DATABASE;
$db_port = (int)(getenv('DEV_DB_PORT') ?: DB_PORT);

$db = new mysqli($db_hostname, $db_username, $db_password, $db_database, $db_port);
mysqli_set_charset($db, "utf8");

if($db->connect_errno) {
	printf("Connect to database failed: %s\n", $db->connect_error);
	exit();
}

?>
