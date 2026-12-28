<?php
/**
 * Repeatable OpenCart 1.5 -> 3.0 data migration for the dev schema.
 *
 * Rows are loaded into staging tables first. The live target tables are only
 * swapped out, in one atomic RENAME, after every row count has matched, so a
 * failed run leaves the target as it was. A successful run REPLACES the target
 * catalog and language tables.
 *
 * Usage:
 *   DEV_MIG_SRC_HOST=127.0.0.1 DEV_MIG_SRC_USER=root DEV_MIG_SRC_PASS='' DEV_MIG_SRC_DB=legacy_db \
 *   DEV_MIG_SRC_PREFIX=oc_ DEV_DB_HOSTNAME=127.0.0.1 DEV_DB_USERNAME=root DEV_DB_PASSWORD='' \
 *   DEV_DB_DATABASE=galleon_dev DEV_DB_PREFIX=oc_ php dev/migration/migrate_oc_core.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const PDF_MAX_BYTES = 4000000; // Legacy vqmod limit.

function env_or(string $key, string $default): string {
	$value = getenv($key);
	return $value === false || $value === '' ? $default : $value;
}

function connect_db(string $host, string $user, string $pass, string $db, int $port): mysqli {
	$conn = new mysqli($host, $user, $pass, $db, $port);
	$conn->set_charset('utf8mb4');
	return $conn;
}

function quote_identifier(string $name): string {
	return '`' . str_replace('`', '``', $name) . '`';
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

/** Column definitions from SHOW COLUMNS, keyed by column name. */
function columns_for(mysqli $db, string $table): array {
	$columns = array();

	foreach ($db->query('SHOW COLUMNS FROM ' . quote_identifier($table)) as $row) {
		$columns[$row['Field']] = $row;
	}

	return $columns;
}

function row_count(mysqli $db, string $table): int {
	return (int) $db->query('SELECT COUNT(*) AS c FROM ' . quote_identifier($table))->fetch_assoc()['c'];
}

/** Identifies the schema a connection points at, independent of how the host was spelled. */
function schema_identity(mysqli $db): string {
	return implode('|', $db->query('SELECT @@hostname, @@port, @@datadir, DATABASE()')->fetch_row());
}

/** Widen staging VARCHARs that are narrower than the source, e.g. upc 24 -> 12. */
function widen_columns(mysqli $db, string $table, array $src_columns, array $dst_columns): void {
	foreach ($dst_columns as $name => $dst) {
		if (!isset($src_columns[$name])
			|| !preg_match('/^varchar\((\d+)\)/i', $src_columns[$name]['Type'], $src_len)
			|| !preg_match('/^varchar\((\d+)\)/i', $dst['Type'], $dst_len)
			|| (int) $src_len[1] <= (int) $dst_len[1]) {
			continue;
		}

		$definition = 'varchar(' . (int) $src_len[1] . ')' . ($dst['Null'] === 'NO' ? ' NOT NULL' : ' NULL');

		if ($dst['Default'] !== null) {
			$definition .= " DEFAULT '" . $db->real_escape_string($dst['Default']) . "'";
		}

		$db->query('ALTER TABLE ' . quote_identifier($table) . ' MODIFY ' . quote_identifier($name) . ' ' . $definition);
		echo "WIDENED {$name} to varchar({$src_len[1]}) to fit legacy data\n";
	}
}

function transform_row(string $suffix, array $row, array $dst_columns): array {
	if (isset($dst_columns['meta_title']) && !isset($row['meta_title'])) {
		$row['meta_title'] = $row['name'];
	}

	// OpenCart 3 keeps uploads under image/catalog/ instead of image/data/.
	if (isset($row['image']) && in_array($suffix, array('category', 'product', 'product_image', 'manufacturer', 'option_value'), true)) {
		$row['image'] = preg_replace('#^data/#', 'catalog/', $row['image']);
	}

	// Renamed in OpenCart 2.
	if ($suffix === 'product_option' && isset($dst_columns['value']) && array_key_exists('option_value', $row)) {
		$row['value'] = $row['option_value'];
	}

	// The storefront relies on language_id 1 = English; OpenCart 3 knows it as en-gb.
	if ($suffix === 'language' && (int) $row['language_id'] === 1) {
		if (stripos($row['code'], 'en') !== 0) {
			throw new RuntimeException("Legacy language_id 1 is '{$row['code']}', expected English.");
		}

		$row['code'] = 'en-gb';
		$row['image'] = 'gb.png';
	}

	return $row;
}

function insert_rows(mysqli $db, string $table, array $columns, iterable $rows): void {
	$sql = 'INSERT INTO ' . quote_identifier($table)
		. ' (' . implode(', ', array_map('quote_identifier', $columns)) . ')'
		. ' VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
	$stmt = $db->prepare($sql);
	$types = str_repeat('s', count($columns));

	foreach ($rows as $row) {
		$values = array();

		foreach ($columns as $column) {
			$values[] = $row[$column];
		}

		$stmt->bind_param($types, ...$values);
		$stmt->execute();
	}

	$stmt->close();
}

$src_db = env_or('DEV_MIG_SRC_DB', '');
$src_prefix = env_or('DEV_MIG_SRC_PREFIX', 'oc_');
$dst_prefix = env_or('DEV_DB_PREFIX', 'oc_');

if ($src_db === '') {
	fwrite(STDERR, "ERROR: DEV_MIG_SRC_DB is required.\n");
	exit(1);
}

$required = array(
	'language',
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

// Data hanging off products and categories. The OpenCart installer ships demo rows in these,
// keyed by IDs that real products also use, so they are replaced even when the legacy table is empty.
$related = array(
	'manufacturer',
	'manufacturer_to_store',
	'attribute',
	'attribute_description',
	'attribute_group',
	'attribute_group_description',
	'option',
	'option_description',
	'option_value',
	'option_value_description',
	'product_attribute',
	'product_option',
	'product_option_value',
	'product_discount',
	'product_special',
	'product_reward',
	'product_related',
	'product_filter',
	'product_to_download',
	'product_to_layout',
	'category_filter',
	'category_to_layout'
);

$staged = array(); // destination table => staging table
$counts = array();
$target = null;
$swapped = false;

try {
	$source = connect_db(
		env_or('DEV_MIG_SRC_HOST', '127.0.0.1'),
		env_or('DEV_MIG_SRC_USER', 'root'),
		env_or('DEV_MIG_SRC_PASS', ''),
		$src_db,
		(int) env_or('DEV_MIG_SRC_PORT', '3306')
	);
	$target = connect_db(
		env_or('DEV_DB_HOSTNAME', '127.0.0.1'),
		env_or('DEV_DB_USERNAME', 'root'),
		env_or('DEV_DB_PASSWORD', ''),
		env_or('DEV_DB_DATABASE', 'galleon_dev'),
		(int) env_or('DEV_DB_PORT', '3306')
	);

	if (schema_identity($source) === schema_identity($target) && $src_prefix === $dst_prefix) {
		throw new RuntimeException('Source and target are the same tables. Nothing was changed.');
	}

	// Fail on truncation, but allow the zero dates found in OpenCart 1.5 data.
	$target->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");

	$missing = array();

	foreach ($required as $suffix) {
		if (!table_exists($source, $src_prefix . $suffix)) {
			$missing[] = "source {$src_prefix}{$suffix}";
		}

		if (!table_exists($target, $dst_prefix . $suffix)) {
			$missing[] = "target {$dst_prefix}{$suffix}";
		}
	}

	if ($missing) {
		throw new RuntimeException('Missing tables: ' . implode(', ', $missing));
	}

	$tables = $required;

	foreach ($related as $suffix) {
		if (table_exists($target, $dst_prefix . $suffix)) {
			$tables[] = $suffix;
		}
	}

	foreach ($tables as $suffix) {
		$src_table = $src_prefix . $suffix;
		$dst_table = $dst_prefix . $suffix;
		$staging = $dst_prefix . '_mig_' . $suffix;

		$dst_columns = columns_for($target, $dst_table);

		$target->query('DROP TABLE IF EXISTS ' . quote_identifier($staging));
		$target->query('CREATE TABLE ' . quote_identifier($staging) . ' LIKE ' . quote_identifier($dst_table));
		$staged[$dst_table] = $staging;

		if (!table_exists($source, $src_table)) {
			echo "NOTE {$dst_table}: no legacy table, left empty\n";
			continue;
		}

		$src_columns = columns_for($source, $src_table);
		widen_columns($target, $staging, $src_columns, $dst_columns);

		$columns = array_keys(array_intersect_key($dst_columns, $src_columns));

		if (isset($dst_columns['meta_title']) && !isset($src_columns['meta_title'])) {
			$columns[] = 'meta_title';
		}

		$renamed = array();

		if ($suffix === 'product_option' && isset($dst_columns['value'], $src_columns['option_value'])) {
			$columns[] = 'value';
			$renamed['option_value'] = true;
		}

		$dropped = array_keys(array_diff_key($src_columns, $dst_columns, $renamed));

		if ($dropped) {
			echo "NOTE {$src_table}: columns with no target, not copied: " . implode(', ', $dropped) . "\n";
		}

		$rows = array();

		foreach ($source->query('SELECT * FROM ' . quote_identifier($src_table)) as $row) {
			$rows[] = transform_row($suffix, $row, $dst_columns);
		}

		insert_rows($target, $staging, $columns, $rows);

		$counts[$suffix] = array(row_count($source, $src_table), row_count($target, $staging));
	}

	// OpenCart 1.5 keeps SEO keywords in url_alias; 3.0 uses seo_url.
	if (table_exists($source, $src_prefix . 'url_alias') && table_exists($target, $dst_prefix . 'seo_url')) {
		$dst_table = $dst_prefix . 'seo_url';
		$staging = $dst_prefix . '_mig_seo_url';

		$target->query('DROP TABLE IF EXISTS ' . quote_identifier($staging));
		$target->query('CREATE TABLE ' . quote_identifier($staging) . ' LIKE ' . quote_identifier($dst_table));
		$staged[$dst_table] = $staging;

		$rows = array();

		foreach ($source->query('SELECT `query`, `keyword` FROM ' . quote_identifier($src_prefix . 'url_alias')) as $row) {
			$rows[] = $row + array('store_id' => 0, 'language_id' => 1);
		}

		insert_rows($target, $staging, array('store_id', 'language_id', 'query', 'keyword'), $rows);

		$counts['seo_url'] = array(row_count($source, $src_prefix . 'url_alias'), row_count($target, $staging));
	}

	foreach ($counts as $suffix => list($src_count, $dst_count)) {
		if ($src_count !== $dst_count) {
			throw new RuntimeException("Row count mismatch for {$suffix}: source={$src_count} staged={$dst_count}");
		}
	}

	$handled = $tables;

	if (isset($counts['seo_url'])) {
		$handled[] = 'url_alias';
	}

	$skipped = array();

	foreach ($source->query('SHOW TABLES') as $row) {
		$table = (string) reset($row);
		$suffix = substr($table, strlen($src_prefix));

		if (strpos($table, $src_prefix) === 0 && !in_array($suffix, $handled, true) && strpos($suffix, '_mig_') !== 0) {
			$count = row_count($source, $table);

			if ($count > 0) {
				$skipped[] = "{$table} ({$count})";
			}
		}
	}

	$embedded = 0;

	foreach (array('product_description', 'category_description') as $suffix) {
		$result = $source->query('SELECT COUNT(*) AS c FROM ' . quote_identifier($src_prefix . $suffix) . " WHERE `description` LIKE '%image/data/%'");
		$embedded += (int) $result->fetch_assoc()['c'];
	}

	$renames = array();
	$old_tables = array();

	foreach ($staged as $dst_table => $staging) {
		$old = $staging . '_old';
		$target->query('DROP TABLE IF EXISTS ' . quote_identifier($old));
		$renames[] = quote_identifier($dst_table) . ' TO ' . quote_identifier($old);
		$renames[] = quote_identifier($staging) . ' TO ' . quote_identifier($dst_table);
		$old_tables[] = quote_identifier($old);
	}

	$target->query('RENAME TABLE ' . implode(', ', $renames));
	$swapped = true;
	$staged = array();
	$target->query('DROP TABLE IF EXISTS ' . implode(', ', $old_tables));

	if (table_exists($target, $dst_prefix . 'setting')) {
		$target->query('UPDATE ' . quote_identifier($dst_prefix . 'setting') . " SET `value` = '" . PDF_MAX_BYTES . "' WHERE `key` = 'config_file_max_size'");
	}

	// The storefront menu is cached on disk.
	$menu_cache = __DIR__ . '/../cache/top_categories';

	if (is_file($menu_cache) && !unlink($menu_cache)) {
		echo "NOTE could not delete {$menu_cache}; it refreshes on its own within 5 minutes.\n";
	}

	echo "\nReconciliation summary:\n";

	foreach ($counts as $suffix => list($src_count, $dst_count)) {
		echo sprintf("- %-22s source=%-8d target=%-8d OK\n", $suffix, $src_count, $dst_count);
	}

	if ($skipped) {
		echo "\nSource tables with data that this script does NOT migrate:\n  " . implode(', ', $skipped) . "\n";
	}

	if ($embedded) {
		echo "\nNOTE {$embedded} description(s) embed 'image/data/' links; check them by hand.\n";
	}

	echo "\nDone.\n";
} catch (Throwable $e) {
	if ($swapped) {
		fwrite(STDERR, "The new data IS in place, but a clean-up step failed: " . $e->getMessage() . "\n");
		exit(2);
	}

	foreach ($staged as $staging) {
		$target->query('DROP TABLE IF EXISTS ' . quote_identifier($staging));
	}

	fwrite(STDERR, "Migration failed, target unchanged: " . $e->getMessage() . "\n");
	exit(1);
}
