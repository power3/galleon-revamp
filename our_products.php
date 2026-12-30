<?php
	require_once('includes/application.php');
	require_once('includes/catalog.php');
	require_once('includes/theme.php');

	$categoryID = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
	$sectionName = isset($_GET['section']) ? (string) $_GET['section'] : '';

	$bannerStr = PRODUCTS_BANNER;

	include_once('includes/header.php');

	// Visiting Our Products with no category opens the first one, currently Toys.
	if (CATEGORY_PREVIEW && !$categoryID && $sectionName === '' && $topCategories) {
		if (!empty($topCategories[0]['category_id'])) {
			$categoryID = (int) $topCategories[0]['category_id'];
		} else {
			$sectionName = $topCategories[0]['icon'];
		}
	}

	$categoryTree = getCategoryTree($categoryID);
	$previewRoot = CATEGORY_PREVIEW && !$categoryID;
	$categories = $previewRoot ? [] : getCategories($categoryID);
	$products = $previewRoot ? [] : getProducts($categoryID);

	if (CATEGORY_PREVIEW) {
		$selected = previewSelection($topCategories, $categoryTree, $previewRoot ? $sectionName : '');
		$section = $topCategories[$selected] ?? null;
		if ($section && !isset($section['category_id'])) {
			array_unshift($categoryTree, $section);
			if ($previewRoot) {
				$categories = $section['sub_categories'];
			}
		}
	} else {
		$selected = array_search($categoryTree[0]['category_id'] ?? 0, array_column($topCategories, 'category_id'));
	}
	$productAccent = categoryAccent((int) $selected);
?>
	<?php if (CATEGORY_PREVIEW) { ?>
	<nav class="category-strip<?php if ($section) echo ' compact'; ?>" aria-label="Product categories">
		<?php foreach ($topCategories as $position => $item) { ?>
		<a href="<?php echo categoryLink($item); ?>" style="--accent: <?php echo categoryAccent($position); ?>"<?php if ($selected === $position) echo ' aria-current="true"'; ?>>
			<?php echo previewIcon($item['icon']); ?>
			<span><?php echo $item['category_name']; ?></span>
		</a>
		<?php } ?>
	</nav>
	<?php } ?>

	<?php if($categoryTree) { ?>
	<div class="crumbs">
	<?php if (CATEGORY_PREVIEW) { ?><a href="our_products.php">Our Products</a> / <?php } ?>
	<?php
		foreach($categoryTree as $t=>$crumb) {
			if($t > 0)
				echo " / ";
			echo '<a href="' . categoryLink($crumb) . '">' . $crumb['category_name'] . '</a>';
		}
	?>
	</div>
	<?php } ?>

	<?php if ($previewRoot && isset($section['intro'])) { ?>
	<section class="category-feature" style="--accent: <?php echo $productAccent; ?>">
		<?php echo previewIcon($section['icon']); ?>
		<div>
			<h2><?php echo $section['category_name']; ?></h2>
			<p><?php echo $section['intro']; ?></p>
			<a class="category-action" href="mailto:galleon@hkstar.com?subject=<?php echo rawurlencode('Enquiry: ' . $section['category_name']); ?>">Enquire</a>
		</div>
	</section>
	<?php } elseif ($previewRoot && count($categories) === 1) { ?>
	<a class="category-feature" style="--accent: <?php echo $productAccent; ?>" href="<?php echo categoryLink($categories[0]); ?>">
		<img src="cms/image/<?php echo $categories[0]['image']; ?>" alt="" />
		<div>
			<h2><?php echo $categories[0]['category_name']; ?></h2>
			<span class="category-action">View products</span>
		</div>
	</a>
	<?php } elseif ($categories) { ?>
	<div class="tiles <?php echo count($categories) > 3 ? 'cols-4' : 'cols-3'; ?>">
	<?php foreach($categories as $position=>$category) { ?>
		<a class="tile category" style="--accent: <?php echo categoryAccent($position); ?>" href="our_products.php?category_id=<?php echo $category['category_id']; ?>">
			<span class="tile-window"><img src="cms/image/<?php echo $category['image'] != '' ? $category['image'] : 'catalog/categories/default.jpg'; ?>" alt="" /></span>
			<span class="tile-name"><?php echo $category['category_name']; ?></span>
			<span class="tile-more">More</span>
		</a>
	<?php } ?>
	</div>
	<?php } ?>

	<?php if($products) { ?>
	<div class="tiles cols-4">
	<?php foreach($products as $product) { ?>
		<a class="tile product" style="--accent: <?php echo $productAccent; ?>" href="product_detail.php?product_id=<?php echo $product['product_id']; ?>">
			<span class="tile-window"><img src="cms/image/<?php echo $product['image'] != '' ? $product['image'] : 'catalog/products/default.jpg'; ?>" alt="" loading="lazy" /></span>
			<span class="tile-name"><?php echo $product['name']; ?></span>
			<span class="tile-more">More</span>
		</a>
	<?php } ?>
	</div>
	<?php } ?>
<?php
	include_once('includes/footer.php');
?>
