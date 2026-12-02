<?php
/**
 * Plantilla propia del plugin (solo si se elige "Plantilla propia" en Ajustes).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nce_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();

if ( $nce_block_theme ) {
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php
	wp_body_open();
	echo do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' ); // phpcs:ignore
} else {
	get_header();
}

while ( have_posts() ) :
	the_post();
	ob_start();
	the_content();
	$nce_contenido = ob_get_clean();
	echo nce_render_pagina( get_post(), $nce_contenido ); // phpcs:ignore WordPress.Security.EscapeOutput
endwhile;

if ( $nce_block_theme ) {
	echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ); // phpcs:ignore
	wp_footer();
	echo '</body></html>';
} else {
	get_footer();
}
