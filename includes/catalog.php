<?php
require_once("db_config.php");
require_once("application.php");
require_once("jsonwrapper/jsonwrapper.php");

function catalog_table($name) {
	return DB_PREFIX . $name;
}

define('TOP_CATEGORY_CACHE', __DIR__ . '/../cache/top_categories');
define('TOP_CATEGORY_CACHE_TTL', 300);

function genTopCategoryCache($force=false) {
	$cacheFile = TOP_CATEGORY_CACHE;

	// Expires so that category edits made in the admin show up.
	if($force || !file_exists($cacheFile) || time() - filemtime($cacheFile) > TOP_CATEGORY_CACHE_TTL) {
		$topCategories = array();

		foreach(array("en"=>1, "tc"=>2) as $lang=>$langID) {
			$topCategories[$lang] = getCategories(0, $langID);

			foreach($topCategories[$lang] as $key=>$topCategory) {
				$topCategories[$lang][$key]["sub_categories"] = getCategories($topCategory["category_id"], $langID);
			}
		}

		if(!is_dir(dirname($cacheFile))) {
			mkdir(dirname($cacheFile), 0775, true);
		}

		file_put_contents($cacheFile, json_encode($topCategories), LOCK_EX);
	}
}

function getCategoryTree($categoryID) {
	global $db;

	$results = array();
	$langID = $_SESSION['lang_id'];

	$sql = "select cd.category_id, cd.name from " . catalog_table('category_path') . " cp, " . catalog_table('category_description') . " cd where cp.path_id = cd.category_id and cp.category_id = ? and cd.language_id = ? order by cp.level";

	if($stmt = $db->prepare($sql)) {
		$stmt->bind_param("dd", $categoryID, $langID);
		$stmt->execute();
		$stmt->bind_result($categoryID, $categoryName);

		while($stmt->fetch()) {
			$results[] = array('category_id'=>$categoryID, 'category_name'=>$categoryName);
		}
	}

	if(isset($stmt) && $stmt instanceof mysqli_stmt) {
		$stmt->close();
	}

	return $results;
}

function getCategories($parentID=0, $langID=false) {
	global $db;

	$results = array();

	if(!$langID)
		$langID = $_SESSION['lang_id'];

	$sql = "select c.category_id, cd.name, c.image from " . catalog_table('category') . " c, " . catalog_table('category_description') . " cd where c.category_id = cd.category_id and  c.status = 1 and c.parent_id = ? and cd.language_id = ? order by c.sort_order";

	if($stmt = $db->prepare($sql)) {
		$stmt->bind_param("dd", $parentID, $langID);
		$stmt->execute();
		$stmt->bind_result($categoryID, $categoryName, $image);

		while($stmt->fetch()) {
			//printf("Category: %s, %s<br/>", $categoryID, $categoryName);
			$results[] = array('category_id'=>$categoryID, 'category_name'=>$categoryName, 'image'=>$image);
		}
	}

	if(isset($stmt) && $stmt instanceof mysqli_stmt) {
		$stmt->close();
	}

	return $results;
}

function getProducts($categoryID=0) {
	global $db;

	$results = array();
	$langID = $_SESSION['lang_id'];

	$sql = "select p.product_id, p.model, p.upc, pd.name, pd.meta_description, p.image from " . catalog_table('product') . " p, " . catalog_table('product_to_category') . " p2c, " . catalog_table('product_description') . " pd where p.product_id = p2c.product_id and p.product_id = pd.product_id and p.status = 1 and p2c.category_id = ? and pd.language_id = ? order by p.sort_order";

	if($stmt = $db->prepare($sql)) {
		$stmt->bind_param("dd", $categoryID, $langID);
		$stmt->execute();
		$stmt->bind_result($productID, $modelNo, $productNo, $name, $brand, $image);

		while($stmt->fetch()) {
			//printf("Product: %s, %s, %s, %s, %s<br/>", $productID, $modelNo, $productNo, $brand, $name);
			$results[] = array('product_id'=>$productID, 'model_no'=>$modelNo, 'product_no'=>$productNo, 'brand'=>$brand, 'name'=>$name, 'image'=>$image);
		}
	}

	if(isset($stmt) && $stmt instanceof mysqli_stmt) {
		$stmt->close();
	}

	return $results;
}

function getProductDetail($productID=0) {
	global $db;

	$result = array();
	$langID = $_SESSION['lang_id'];

	$sql = "select p.model, p.upc, pd.name, pd.description, pd.meta_description, p2c.category_id from " . catalog_table('product') . " p, " . catalog_table('product_description') . " pd, " . catalog_table('product_to_category') . " p2c where p.product_id = pd.product_id and p.product_id = p2c.product_id and p.status = 1 and p.product_id = ? and pd.language_id = ?";

	if($stmt = $db->prepare($sql)) {
		$stmt->bind_param("dd", $productID, $langID);
		$stmt->execute();
		$stmt->bind_result($modelNo, $productNo, $name, $description, $brand, $categoryID);

		if($stmt->fetch()) {
			//printf("Product: %s, %s, %s, %s, %s<br/>", $modelNo, $productNo, $brand, $name, html_entity_decode($description));
			$stmt->close();

			$images = array();
			$pdfs = array();
			$imgSql = "select image from " . catalog_table('product_image') . " where product_id = ? order by sort_order";

			if($imgStmt = $db->prepare($imgSql)) {
				$imgStmt->bind_param("d", $productID);
				$imgStmt->execute();
				$imgStmt->bind_result($image);

				while($imgStmt->fetch()) {
					$ext = strrchr($image, '.');
					if(strtolower($ext) != '.pdf') {
						$images[] = $image;
					} else {
						$pdfs[] = $image;
					}
				}
			}

			$result = array('product_id'=>$productID, 'model_no'=>$modelNo, 'product_no'=>$productNo, 'brand'=>$brand, 'name'=>$name, 'description'=>html_entity_decode($description), 'category_id'=>$categoryID, 'images'=>$images, 'pdfs'=>$pdfs);
		}
	}

	if(isset($imgStmt) && $imgStmt instanceof mysqli_stmt) {
		$imgStmt->close();
	}

	return $result;
}

genTopCategoryCache();
?>
