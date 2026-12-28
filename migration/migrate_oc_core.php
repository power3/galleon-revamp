<?php
/**
 * Repeatable OpenCart data migration for dev schema.
 *
 * Usage:
 *   DEV_MIG_SRC_HOST=127.0.0.1 DEV_MIG_SRC_USER=root DEV_MIG_SRC_PASS='' DEV_MIG_SRC_DB=legacy_db \
 *   DEV_MIG_SRC_PREFIX=oc_ DEV_DB_HOSTNAME=127.0.0.1 DEV_DB_USERNAME=root DEV_DB_PASSWORD='' \
 *   DEV_DB_DATABASE=galleon_dev DEV_DB_PREFIX=oc_ php dev/migration/migrate_oc_core.php
 */

declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function env_or(string $key, string $default): string {
	$value = getenv($key);
	return $value === false || $value === '' ? $default : $value;
}

function connect_db(string $host, string $user, string $pass, string $db, int $port): mysqli {
	$conn = new mysqli($host, $user, $pass, $db, $port);
	$conn->set_charset('utf8mb4');
	return $conn;
}

function table_exists(mysqli $db, string $table): bool {
	$stmt = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1');
	$stmt->bind_param('s', $table);
	$stmt->execute();
	$stmt->store_result();
	$exists = $stmt->num_rows > 0;
	$stmt->close();
	return $exists;
}

function columns_for(mysqli $db, string $table): array {
	$columns = array();
	$result = $db->query("SHOW COLUMNS FROM `{$table}`");

	while ($row = $result->fetch_assoc()) {
		$columns[] = $row['Field'];
	}

	$result->free();
	return $columns;
}

function quote_identifier(string $column): string {
	return '`' . str_replace('`', '``', $column) . '`';
}

$src_host = env_or('DEV_MIG_SRC_HOST', '127.0.0.1');
$src_user = env_or('DEV_MIG_SRC_USER', 'root');
$src_pass = env_or('DEV_MIG_SRC_PASS', '');
$src_db = env_or('DEV_MIG_SRC_DB', '');
$src_port = (int) env_or('DEV_MIG_SRC_PORT', '3306');
$src_prefix = env_or('DEV_MIG_SRC_PREFIX', 'oc_');

$dst_host = env_or('DEV_DB_HOSTNAME', '127.0.0.1');
$dst_user = env_or('DEV_DB_USERNAME', 'root');
$dst_pass = env_or('DEV_DB_PASSWORD', '');
$dst_db = env_or('DEV_DB_DATABASE', 'galleon_dev');
$dst_port = (int) env_or('DEV_DB_PORT', '3306');
$dst_prefix = env_or('DEV_DB_PREFIX', 'oc_');

if ($src_db === '') {
	fwrite(STDERR, "ERROR: DEV_MIG_SRC_DB is required.\n");
	exit(1);
}

$source = connect_db($src_host, $src_user, $src_pass, $src_db, $src_port);
$target = connect_db($dst_host, $dst_user, $dst_pass, $dst_db, $dst_port);

$table_suffixes = array(
	'category',
	'category_description',
	'category_path',
	'category_to_store',
	'product',
	'product_description',
	'product_image',
	'product_to_category',
	'product_to_store'
);

$counts = array();

try {
	$target->begin_transaction();
	$target->query('SET FOREIGN_KEY_CHECKS = 0');

	foreach ($table_suffixes as $suffix) {
		$src_table = $src_prefix . $suffix;
		$dst_table = $dst_prefix . $suffix;

		if (!table_exists($source, $src_table)) {
			echo "SKIP source table missing: {$src_table}\n";
			continue;
		}

		if (!table_exists($target, $dst_table)) {
			echo "SKIP target table missing: {$dst_table}\n";
			continue;
		}

		$src_columns = columns_for($source, $src_table);
		$dst_columns = columns_for($target, $dst_table);
		$common_columns = array_values(array_intersect($dst_columns, $src_columns));

		if (!$common_columns) {
			echo "SKIP no shared columns: {$src_table} -> {$dst_table}\n";
			continue;
		}

		$column_sql = implode(', ', array_map('quote_identifier', $common_columns));

		$target->query("TRUNCATE TABLE `{$dst_table}`");
		$target->query("INSERT INTO `{$dst_table}` ({$column_sql}) SELECT {$column_sql} FROM `{$src_table}`");

		$src_count_result = $source->query("SELECT COUNT(*) AS c FROM `{$src_table}`");
		$dst_count_result = $target->query("SELECT COUNT(*) AS c FROM `{$dst_table}`");
		$src_count = (int) $src_count_result->fetch_assoc()['c'];
		$dst_count = (int) $dst_count_result->fetch_assoc()['c'];
		$src_count_result->free();
		$dst_count_result->free();

		$counts[] = array(
			'suffix' => $suffix,
			'source' => $src_count,
			'target' => $dst_count
		);

		echo "MIGRATED {$src_table} -> {$dst_table}: {$src_count} rows\n";
	}

	// Legacy OpenCart 1.5 commonly stores SEO data in url_alias.
	$src_url_alias = $src_prefix . 'url_alias';
	$dst_url_alias = $dst_prefix . 'url_alias';
	$dst_seo_url = $dst_prefix . 'seo_url';

	if (table_exists($source, $src_url_alias) && table_exists($target, $dst_url_alias)) {
		$target->query("TRUNCATE TABLE `{$dst_url_alias}`");
		$target->query("INSERT INTO `{$dst_url_alias}` (`query`, `keyword`) SELECT `query`, `keyword` FROM `{$src_url_alias}`");

		$src_count_result = $source->query("SELECT COUNT(*) AS c FROM `{$src_url_alias}`");
		$dst_count_result = $target->query("SELECT COUNT(*) AS c FROM `{$dst_url_alias}`");
		$src_count = (int) $src_count_result->fetch_assoc()['c'];
		$dst_count = (int) $dst_count_result->fetch_assoc()['c'];
		$src_count_result->free();
		$dst_count_result->free();

		$counts[] = array(
			'suffix' => 'url_alias',
			'source' => $src_count,
			'target' => $dst_count
		);

		echo "MIGRATED {$src_url_alias} -> {$dst_url_alias}: {$src_count} rows\n";
	} elseif (table_exists($source, $src_url_alias) && table_exists($target, $dst_seo_url)) {
		$target->query("TRUNCATE TABLE `{$dst_seo_url}`");
		$target->query("INSERT INTO `{$dst_seo_url}` (`store_id`, `language_id`, `query`, `keyword`) SELECT 0, 1, `query`, `keyword` FROM `{$src_url_alias}`");

		$src_count_result = $source->query("SELECT COUNT(*) AS c FROM `{$src_url_alias}`");
		$dst_count_result = $target->query("SELECT COUNT(*) AS c FROM `{$dst_seo_url}`");
		$src_count = (int) $src_count_result->fetch_assoc()['c'];
		$dst_count = (int) $dst_count_result->fetch_assoc()['c'];
		$src_count_result->free();
		$dst_count_result->free();

		$counts[] = array(
			'suffix' => 'seo_url_from_url_alias',
			'source' => $src_count,
			'target' => $dst_count
		);

		echo "MIGRATED {$src_url_alias} -> {$dst_seo_url}: {$src_count} rows\n";
	}

	$target->query('SET FOREIGN_KEY_CHECKS = 1');
	$target->commit();
} catch (Throwable $e) {
	$target->query('SET FOREIGN_KEY_CHECKS = 1');
	$target->rollback();
	fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
	exit(1);
}

echo "\nReconciliation summary:\n";

foreach ($counts as $row) {
	$status = $row['source'] === $row['target'] ? 'OK' : 'MISMATCH';
	echo sprintf("- %-22s source=%-8d target=%-8d %s\n", $row['suffix'], $row['source'], $row['target'], $status);
}

echo "\nDone.\n";
