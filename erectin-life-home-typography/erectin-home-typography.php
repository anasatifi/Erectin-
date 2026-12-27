<?php
/**
 * Plugin Name: Erectin typography
 * Description: خط عربي واضح وأحجام أصغر للصفحة الرئيسية وصفحات المنتجات والمتجر والتصنيفات.
 *
 * Front page: home.css. Single products: product.css. Shop, product
 * categories and tags: shop.css. The "buy now" button on product cards, on
 * all of these pages: buy-button.css. Nothing in the theme, Elementor data,
 * product text or images is changed.
 * To undo one part, delete its CSS file. To undo all, delete this file and
 * the erectin-home-typography folder.
 */

defined( 'ABSPATH' ) || exit;

function erectin_typography_file() {
	if ( is_front_page() ) {
		$name = 'home.css';
	} elseif ( is_singular( 'product' ) ) {
		$name = 'product.css';
	} elseif ( is_post_type_archive( 'product' ) || is_tax( array( 'product_cat', 'product_tag' ) ) ) {
		$name = 'shop.css';
	} else {
		return '';
	}
	$file = __DIR__ . '/erectin-home-typography/' . $name;
	return is_readable( $file ) ? $file : '';
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( erectin_typography_file() ) {
			wp_enqueue_style(
				'erectin-home-font',
				'https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap',
				array(),
				null
			);
		}
	}
);

// After priority 999, where the site's own RTL snippet prints its rules.
add_action(
	'wp_head',
	static function () {
		$file = erectin_typography_file();
		if ( $file ) {
			$css    = file_get_contents( $file );
			$button = __DIR__ . '/erectin-home-typography/buy-button.css';
			if ( is_readable( $button ) ) {
				$css .= file_get_contents( $button );
			}
			echo "<style id=\"erectin-home-typography\">\n" . $css . "</style>\n"; // phpcs:ignore
		}
	},
	1000
);
