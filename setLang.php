<?php
	require_once('includes/application.php');

	$languages = array('en' => 1, 'tc' => 2);
	$lang = isset($_GET['lang']) && is_string($_GET['lang']) ? $_GET['lang'] : '';

	if(isset($languages[$lang])) {
		$_SESSION['lang'] = $lang;
		$_SESSION['lang_id'] = $languages[$lang];
	}

	header('Location: ' . (!empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php'));
