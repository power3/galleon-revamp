<?php
	$largeBannerStr =
		'<div class="banner">' .
		'	<div class="banner_show" id="banner_show">' .
		'		<a href="about_us.php" class="bannger_inbox"><img src="images/home-sign.webp?ver=2" width="4000" height="828" alt="About Galleon Group, since 1968" /></a>' .
		'		<a href="our_products.php?category_id=20" class="bannger_inbox"><img class="coffee-slide" src="images/home-coffee.webp?ver=2" width="4000" height="828" alt="Browse Coffee Makers" /></a>' .
		'		<a href="our_products.php?category_id=73" class="bannger_inbox"><img src="images/home-confectionery.webp?ver=2" width="4000" height="828" alt="Browse Confectionery" /></a>' .
		'		<div class="bannger_inbox slide-fit"><img class="slide-backdrop" src="images/slider01.jpeg?ver=2" alt="" /><img class="slide-photo" src="images/slider01.jpeg?ver=2" width="3200" height="3160" alt="Espresso pouring into a cup" /></div>' .
		'		<div class="bannger_inbox"><img src="images/slider02.jpeg?ver=2" width="3200" height="1716" alt="Container ship at sea" /></div>' .
		'		<div class="bannger_inbox"><img src="images/slider03.jpeg?ver=3" width="2479" height="1632" alt="Steel coils in a warehouse" /></div>' .
		'		<div class="bannger_inbox"><img class="slide-blocks" src="images/slider04.jpeg?ver=3" width="2646" height="1568" alt="Child building with wooden blocks" /></div>' .
		'		<div class="bannger_inbox"><img src="images/slider05.jpeg?ver=2" width="3200" height="2156" alt="Children looking down at the camera" /></div>' .
		'		<div class="bannger_inbox"><img class="slide-sewing" src="images/slider06.jpeg?ver=3" width="2522" height="1632" alt="Garment worker at a sewing machine" /></div>' .
		'		<div class="bannger_inbox"><img class="slide-building" src="images/slider07.jpeg?ver=2" width="3200" height="2402" alt="South Seas Centre building" /></div>' .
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
