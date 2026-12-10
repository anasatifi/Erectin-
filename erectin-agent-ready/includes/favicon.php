<?php
/**
 * Site icon (favicon) for browsers, home screens and search results.
 *
 * Icons live in assets/icons/ (SVG for modern browsers, ICO + PNG fallbacks,
 * a full-bleed apple-touch-icon and a maskable icon for Android). Google shows
 * the icon next to results once it is linked from the homepage, is a multiple
 * of 48px and stays at a stable URL: all three are met here.
 *
 * Also used as the schema.org logo and the MCP Server Card icon, since those
 * call get_site_icon_url(). Disable with: add_filter( 'ear_favicon', '__return_false' );
 */
defined( 'ABSPATH' ) || exit;

function ear_icon_url( $file ) {
	return EAR_URL . 'assets/icons/' . $file . '?v=' . EAR_VERSION;
}

/** Icon file closest to (and not smaller than) a requested size. */
function ear_icon_for_size( $size ) {
	$size = (int) $size;
	if ( $size <= 48 ) {
		return 'favicon-48.png';
	}
	if ( $size <= 96 ) {
		return 'favicon-96.png';
	}
	if ( $size <= 192 ) {
		return 'icon-192.png';
	}
	return 'icon-512.png';
}

function ear_web_manifest() {
	return array(
		'name'             => ear_brand_name(),
		'short_name'       => ear_brand_name(),
		'start_url'        => home_url( '/' ),
		'display'          => 'browser',
		'background_color' => '#16181d',
		'theme_color'      => '#16181d',
		'icons'            => array(
			array( 'src' => ear_icon_url( 'icon-192.png' ), 'sizes' => '192x192', 'type' => 'image/png' ),
			array( 'src' => ear_icon_url( 'icon-512.png' ), 'sizes' => '512x512', 'type' => 'image/png' ),
			array( 'src' => ear_icon_url( 'icon-maskable-512.png' ), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
		),
	);
}

add_action( 'init', static function () {
	if ( ! apply_filters( 'ear_favicon', true ) ) {
		return;
	}

	// /site.webmanifest (served by WordPress, so no file is needed in the web root).
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( $path && trailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ) . 'site.webmanifest' === $path ) {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=86400' );
		echo wp_json_encode( ear_web_manifest(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	// Our icon replaces the one set under Appearance → Customize → Site Identity.
	remove_action( 'wp_head', 'wp_site_icon', 99 );
	remove_action( 'login_head', 'wp_site_icon', 99 );
	remove_action( 'admin_head', 'wp_site_icon' );

	$print = static function () {
		printf( '<link rel="icon" href="%s" sizes="any">' . "\n", esc_url( ear_icon_url( 'favicon.ico' ) ) );
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( ear_icon_url( 'favicon.svg' ) ) );
		printf( '<link rel="icon" href="%s" type="image/png" sizes="48x48">' . "\n", esc_url( ear_icon_url( 'favicon-48.png' ) ) );
		printf( '<link rel="icon" href="%s" type="image/png" sizes="96x96">' . "\n", esc_url( ear_icon_url( 'favicon-96.png' ) ) );
		printf( '<link rel="icon" href="%s" type="image/png" sizes="192x192">' . "\n", esc_url( ear_icon_url( 'icon-192.png' ) ) );
		printf( '<link rel="apple-touch-icon" href="%s" sizes="180x180">' . "\n", esc_url( ear_icon_url( 'apple-touch-icon.png' ) ) );
		printf( '<link rel="manifest" href="%s">' . "\n", esc_url( home_url( '/site.webmanifest' ) ) );
		echo '<meta name="theme-color" content="#16181d">' . "\n";
		echo '<meta name="msapplication-TileColor" content="#16181d">' . "\n";
		printf( '<meta name="msapplication-TileImage" content="%s">' . "\n", esc_url( ear_icon_url( 'icon-192.png' ) ) );
	};
	add_action( 'wp_head', $print, 2 );
	add_action( 'login_head', $print );
	add_action( 'admin_head', $print );

	// Schema logo, MCP Server Card, Rank Math etc. ask WordPress for the site icon.
	add_filter( 'get_site_icon_url', static function ( $url, $size ) {
		return ear_icon_url( ear_icon_for_size( $size ) );
	}, 20, 2 );

	// /favicon.ico requests that reach WordPress (no physical file in the web root).
	add_action( 'do_faviconico', static function () {
		header( 'Content-Type: image/x-icon' );
		header( 'Cache-Control: public, max-age=604800' );
		readfile( EAR_DIR . 'assets/icons/favicon.ico' );
		exit;
	}, 0 );
} );
