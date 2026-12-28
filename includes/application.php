<?php
	session_start();

	// Also resets any invalid value stored by the old setLang.php.
	if(!isset($_SESSION['lang']) || !in_array($_SESSION['lang'], array('en', 'tc'), true)) {
		$_SESSION['lang'] = "en";
		$_SESSION['lang_id'] = 1;
	}
?>
