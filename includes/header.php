<?php
	require_once('includes/application.php');
	require_once('includes/catalog.php');
	require_once('includes/theme.php');

	$lang = $_SESSION['lang'];

	$topCategoryCache = file_get_contents(TOP_CATEGORY_CACHE);
	$topCategories = json_decode($topCategoryCache, true);
	$topCategories = isset($topCategories[$lang]) ? $topCategories[$lang] : array();
	if (CATEGORY_PREVIEW) {
		$topCategories = previewCategories($topCategories);
	}

	// Marks the menu entry of the page being viewed.
	$currentPage = basename($_SERVER['SCRIPT_NAME']);
	if($currentPage == 'product_detail.php')
		$currentPage = 'our_products.php';
	$current = array($currentPage => ' aria-current="page"');

	$pageBackgrounds = array(
		'index.php' => 'page-bg-03',
		'about_us.php' => 'page-bg-01',
		'our_services.php' => 'page-bg-03',
		'our_products.php' => 'page-bg-02',
		'contact.php' => 'page-bg-01',
		'download.php' => 'page-bg-03',
		'client_testimonials.php' => 'page-bg-02',
	);
	$bodyClasses = array(isset($pageBackgrounds[$currentPage]) ? $pageBackgrounds[$currentPage] : 'page-bg-02');
	if (CATEGORY_PREVIEW)
		$bodyClasses[] = 'category-preview';
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Galleon Industrial Ltd.</title>
<link rel="stylesheet" type="text/css" href="css/lrtk.css?ver=2.3" />
<link rel="stylesheet" type="text/css" href="css/style.css?ver=3.2" />
<script type="text/javascript" src="js/jquery-1.10.2.min.js"></script>
<script type="text/javascript" src="js/focus.js?ver=2.1"></script>
</head>

<body class="<?php echo implode(' ', $bodyClasses); ?>">
<div class="topbar">
	<div class="wrap">
		<a class="topbar-domain" href="index.php">galleon-group.com</a>
		<a href="index.php">Home</a>
	</div>
</div>

<div class="navbar">
	<div class="wrap">
		<a class="navbar-logo" href="index.php" aria-label="Galleon Industrial Ltd.">
			<img src="images/galleon-ship.png?ver=2" width="63" height="76" alt="" />
			<span class="brand-name">Galleon <span>Industrial Ltd.</span></span>
		</a>
		<ul class="navbar-menu">
			<li><a href="about_us.php"<?php echo isset($current['about_us.php']) ? $current['about_us.php'] : ''; ?>>About Us</a></li>
			<li><a href="our_services.php"<?php echo isset($current['our_services.php']) ? $current['our_services.php'] : ''; ?>>Our Services</a></li>
			<li class="has-mega">
				<a href="our_products.php"<?php echo isset($current['our_products.php']) ? $current['our_products.php'] : ''; ?>>Our Products</a>
				<div class="mega">
					<div class="wrap">
						<ul class="mega-cats">
						<?php foreach($topCategories as $position=>$topCategory) { ?>
							<li style="--accent: <?php echo categoryAccent($position); ?>">
								<a href="<?php echo categoryLink($topCategory); ?>">
									<?php if (CATEGORY_PREVIEW) echo previewIcon($topCategory['icon']); ?>
									<?php echo $topCategory['category_name']; ?>
								</a>
								<div class="mega-sub">
								<?php if(count($topCategory['sub_categories']) > 0) { ?>
									<ul>
									<?php foreach($topCategory['sub_categories'] as $subCategory) { ?>
										<li><a href="our_products.php?category_id=<?php echo $subCategory['category_id']; ?>"><?php echo $subCategory['category_name']; ?></a></li>
									<?php } ?>
									</ul>
								<?php } else if(isset($topCategory['intro'])) { ?>
									<a class="mega-intro" href="<?php echo categoryLink($topCategory); ?>">
										<?php echo previewIcon($topCategory['icon']); ?>
										<span><?php echo $topCategory['intro']; ?></span>
									</a>
								<?php } else if(!empty($topCategory['image'])) { ?>
									<a class="mega-preview" href="<?php echo categoryLink($topCategory); ?>"><img src="cms/image/<?php echo $topCategory['image']; ?>" alt="<?php echo $topCategory['category_name']; ?>" loading="lazy" /></a>
								<?php } ?>
								</div>
							</li>
						<?php } ?>
						</ul>
						<a class="mega-facebook" href="https://www.facebook.com/pages/Fitness-Expert/236657713207317" target="_blank"><img src="images/facebook.png" width="153" height="51" border="0" alt="Find us on Facebook" /></a>
					</div>
				</div>
			</li>
			<li><a href="contact.php"<?php echo isset($current['contact.php']) ? $current['contact.php'] : ''; ?>>Contact Us</a></li>
		</ul>
	</div>
</div>

<?php echo isset($bannerStr) ? $bannerStr : ''; ?>
<?php echo isset($largeBannerStr) ? $largeBannerStr : ''; ?>

<table width="100%" border="0" cellspacing="0" cellpadding="0">
  <tr>
    <td align="center"><table class="sheet" width="968" border="0" cellpadding="0" cellspacing="0">
      <tr>
        <td valign="top" bgcolor="#FFFFFF"><table width="968" border="0" cellspacing="0" cellpadding="0">
          <tr>
            <td class="content" align="center" valign="top">
