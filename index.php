<?php
	$largeBannerStr =
		'<div class="banner">' .
		'	<div class="banner_show" id="banner_show">' .
		'		<a href="about_us.php" class="bannger_inbox"><img src="images/home-sign.webp" width="2000" height="414" alt="About Galleon Group, since 1968" /></a>' .
		'		<a href="our_products.php?category_id=20" class="bannger_inbox"><img class="coffee-slide" src="images/home-coffee.webp" width="2000" height="414" alt="Browse Coffee Makers" /></a>' .
		'		<a href="our_products.php?category_id=73" class="bannger_inbox"><img src="images/home-confectionery.webp" width="2000" height="414" alt="Browse Confectionery" /></a>' .
		'	</div>' .
		'</div>';

	include_once('includes/application.php');
	include_once('includes/header.php');
?>
<nav class="home-panels" aria-label="Explore Galleon">
	<a class="home-panel home-company" href="about_us.php">
		<svg class="home-art" viewBox="0 0 300 150" aria-hidden="true"><use href="images/home-panels.svg?ver=1.1#company"></use></svg>
		<h2>Our Company <svg aria-hidden="true"><use href="images/home-panels.svg?ver=1.1#arrow"></use></svg></h2>
		<p>Founded in 1968, Galleon is a Hong Kong manufacturer and exporter of toys and housewares.</p>
	</a>
	<a class="home-panel home-services" href="our_services.php">
		<svg class="home-art" viewBox="0 0 300 150" aria-hidden="true"><use href="images/home-panels.svg?ver=1.1#services"></use></svg>
		<h2>Our Services <svg aria-hidden="true"><use href="images/home-panels.svg?ver=1.1#arrow"></use></svg></h2>
		<p>We help you develop new products, from research and design to sourcing and production.</p>
	</a>
	<a class="home-panel home-social" href="https://www.facebook.com/pages/galleon" target="_blank" rel="noopener noreferrer">
		<svg class="home-art" viewBox="0 0 300 150" aria-hidden="true"><use href="images/home-panels.svg?ver=1.1#social"></use></svg>
		<h2>Stay Connected <svg aria-hidden="true"><use href="images/home-panels.svg?ver=1.1#arrow"></use></svg></h2>
		<p>Find Galleon Group on Facebook to follow us or share our page with your team.</p>
	</a>
</nav>
<?php
	include_once('includes/footer.php');
?>
