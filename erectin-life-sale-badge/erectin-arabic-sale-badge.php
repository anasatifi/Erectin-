<?php
/**
 * Plugin Name: Erectin Arabic Sale Badge
 * Description: Shows "تخفيض" instead of "SALE" on the Wavio theme's product sale badge. To undo, delete this file and the erectin-arabic-sale-badge folder.
 * Version:     1.0.0
 */
defined( 'ABSPATH' ) || exit;

/*
 * The theme draws "SALE" as SVG shapes, not text, so translation plugins cannot
 * reach it. Swapping the template here keeps the change when the theme updates.
 */
add_filter( 'wc_get_template', static function ( $template, $name ) {
	if ( ! in_array( $name, array( 'loop/sale-flash.php', 'single-product/sale-flash.php' ), true ) || 'wavio' !== get_template() ) {
		return $template;
	}
	$badge = __DIR__ . '/erectin-arabic-sale-badge/badge.php';
	return is_readable( $badge ) ? $badge : $template;
}, 10, 2 );
