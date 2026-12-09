<?php
/**
 * Fix 1: expose WebMCP tools to in-browser agents.
 *
 * - Imperative API: registers the same tools as the MCP server with
 *   navigator.modelContext.registerTool() on page load. Each tool's execute
 *   callback calls the site's MCP endpoint, so there is one implementation.
 * - Declarative API: the WooCommerce product search form gets toolname /
 *   tooldescription attributes.
 *
 * The script is inline, dependency-free and does nothing in browsers without
 * WebMCP, so it cannot break the page.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', static function () {
	if ( ! ear_is_frontend_page() ) {
		return;
	}
	$config = array(
		'endpoint' => ear_mcp_endpoint(),
		'tools'    => ear_tool_definitions(),
	);
	$json = wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
	$js   = file_get_contents( EAR_DIR . 'assets/webmcp.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	echo "<script id=\"ear-webmcp\">window.EAR_WEBMCP=" . $json . ";\n" . $js . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 1 );

/** Declarative WebMCP annotation on the product search form. */
add_filter( 'get_product_search_form', static function ( $form ) {
	if ( false !== strpos( $form, 'toolname=' ) ) {
		return $form;
	}
	return preg_replace(
		'/<form\b/i',
		'<form toolname="site_product_search" tooldescription="Search this store\'s products by keyword. Opens the search results page listing matching products with prices."',
		$form,
		1
	);
} );
