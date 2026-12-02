<?php
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'astra-child-theme-css',
		get_stylesheet_uri(),
		array( 'astra-theme-css' ),
		wp_get_theme()->get( 'Version' )
	);
}, 15 );