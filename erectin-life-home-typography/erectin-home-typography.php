<?php
/**
 * Plugin Name: Erectin home typography
 * Description: خط عربي واضح وأحجام أصغر للصفحة الرئيسية فقط.
 *
 * Front page only. Nothing in the theme, Elementor data or images is changed.
 * To undo: delete this file and the erectin-home-typography folder.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_front_page() ) {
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
		if ( ! is_front_page() ) {
			return;
		}
		$file = __DIR__ . '/erectin-home-typography/home.css';
		if ( is_readable( $file ) ) {
			echo "<style id=\"erectin-home-typography\">\n" . file_get_contents( $file ) . "</style>\n"; // phpcs:ignore
		}
	},
	1000
);
