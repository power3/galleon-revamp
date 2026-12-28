<?php
// Presentation helpers shared by the header and the product pages.

// Colours repeat when there are more categories than colours.
// All of them are light enough for dark text (--ink in css/style.css).
function categoryAccent($position) {
	$accents = array('#ff6f61', '#ffc928', '#ff7ac0', '#2fd6b5', '#a98bff', '#8fe03a', '#4cc9f5', '#ff9a2e');

	return $accents[$position % count($accents)];
}

// Show Design B on staging. Keep the two local comparison servers independent.
define('CATEGORY_PREVIEW', getenv('DEV_DB_DATABASE') === 'galleon_dev'
	&& (PHP_SAPI !== 'cli-server' || getenv('GALLEON_CATEGORY_PREVIEW') === '1'));
if (CATEGORY_PREVIEW) {
	require_once __DIR__ . '/category_preview.php';
}

function categoryLink($category) {
	if (isset($category['category_id'])) {
		return 'our_products.php?category_id=' . (int) $category['category_id'];
	}
	return 'our_products.php?section=' . rawurlencode($category['icon']);
}

function pageBanner($title, $pattern) {
	return '<div class="page-banner page-banner-' . $pattern . '"><div class="wrap">' .
		'<h1>' . $title . '</h1>' .
		'</div></div>';
}

define('PRODUCTS_BANNER',
	'<div id="opbanner"><div class="wrap">' .
	'<h1>Our Products</h1>' .
	'<img src="images/banner_products.webp?ver=1.0" width="660" height="180" alt="" />' .
	'</div></div>');
?>
