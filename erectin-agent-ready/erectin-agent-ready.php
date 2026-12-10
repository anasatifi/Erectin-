<?php
/**
 * Plugin Name:       Erectin Agent Ready
 * Description:       Makes erectin.info the clearly identified official Erectin site for search and AI engines, and readable and usable by AI agents: WebMCP tools, an MCP server + Server Card, Markdown negotiation, Offer/Organization schema, Content-Signal in robots.txt, footer links to key pages and a single <h1> per page.
 * Version:           1.5.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * Text Domain:       erectin-agent-ready
 */

defined( 'ABSPATH' ) || exit;

define( 'EAR_VERSION', '1.5.0' );
define( 'EAR_FILE', __FILE__ );
define( 'EAR_DIR', plugin_dir_path( __FILE__ ) );
define( 'EAR_URL', plugin_dir_url( __FILE__ ) );

/*
 * ---------------------------------------------------------------------------
 * Configuration. Override any of these in wp-config.php, or with the
 * matching filter (see README.md). Nothing here is guessed for you: fill in
 * the real profile URLs before relying on the sameAs fix.
 * ---------------------------------------------------------------------------
 */

/**
 * External profiles of the business (social, marketplaces, directories).
 * Used for the Organization sameAs links.
 *
 * Example in wp-config.php:
 *   define( 'EAR_SAME_AS', 'https://www.facebook.com/erectin,https://www.instagram.com/erectin' );
 */
function ear_same_as() {
	$raw  = defined( 'EAR_SAME_AS' ) ? EAR_SAME_AS : '';
	$urls = array_filter( array_map( 'trim', is_array( $raw ) ? $raw : explode( ',', (string) $raw ) ) );
	$urls = array_values( array_filter( $urls, static function ( $u ) {
		return (bool) wp_http_validate_url( $u );
	} ) );
	return apply_filters( 'ear_same_as', $urls );
}

/** Value of the Content-Signal line added to robots.txt. */
function ear_content_signal() {
	$value = defined( 'EAR_CONTENT_SIGNAL' ) ? EAR_CONTENT_SIGNAL : 'search=yes, ai-input=yes, ai-train=no';
	return apply_filters( 'ear_content_signal', $value );
}

require_once EAR_DIR . 'includes/helpers.php';
require_once EAR_DIR . 'includes/brand.php';
require_once EAR_DIR . 'includes/html-tools.php';
require_once EAR_DIR . 'includes/schema.php';
require_once EAR_DIR . 'includes/robots.php';
require_once EAR_DIR . 'includes/links.php';
require_once EAR_DIR . 'includes/headings.php';
require_once EAR_DIR . 'includes/markdown.php';
require_once EAR_DIR . 'includes/mcp.php';
require_once EAR_DIR . 'includes/webmcp.php';
require_once EAR_DIR . 'includes/llms.php';
require_once EAR_DIR . 'includes/seo-extras.php';
require_once EAR_DIR . 'includes/favicon.php';
require_once EAR_DIR . 'includes/performance.php';
require_once EAR_DIR . 'includes/cache.php';

register_activation_hook( __FILE__, 'ear_activate' );

/**
 * On activation, make sure an About page exists. It is created as a DRAFT
 * so no placeholder text goes live: edit it and publish it, and the footer
 * link appears automatically.
 */
function ear_activate() {
	if ( ! get_page_by_path( 'about' ) && ! get_page_by_path( 'about-us' ) ) { // Any status, so re-activating never duplicates it.
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 0 === strpos( get_locale(), 'ar' ) ? 'من نحن' : 'About Us',
			'post_name'    => 'about',
			'post_content' => '<!-- Describe who runs this store, where you are based and how to reach you, then publish this page. -->',
		) );
	}
	flush_rewrite_rules( false );
}
