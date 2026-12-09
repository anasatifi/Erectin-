<?php
/**
 * Fix 2: a small, read-only MCP server and its Server Card.
 *
 *   MCP endpoint (Streamable HTTP, JSON responses): POST /wp-json/erectin/v1/mcp
 *   Server Card (SEP-1649):                         GET  /.well-known/mcp/server-card.json
 *
 * The same tool definitions are registered in the browser through WebMCP
 * (see webmcp.php), so in-page agents and remote MCP clients get one toolset.
 */
defined( 'ABSPATH' ) || exit;

const EAR_MCP_PROTOCOL_VERSIONS = array( '2025-11-25', '2025-06-18', '2025-03-26' );

function ear_mcp_endpoint() {
	return rest_url( 'erectin/v1/mcp' );
}

/** Tool definitions (name, description, JSON Schema input, read-only hint). */
function ear_tool_definitions() {
	$tools = array(
		array(
			'name'        => 'search_products',
			'title'       => 'Search products',
			'description' => 'Search the store catalogue. Returns matching products with price, currency, stock status and product page URL. Leave query empty to list all products.',
			'inputSchema' => array(
				'type'       => 'object',
				'properties' => array(
					'query' => array( 'type' => 'string', 'description' => 'Words to search for in product names and descriptions.' ),
					'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 10, 'description' => 'Maximum number of products to return.' ),
				),
				'additionalProperties' => false,
			),
		),
		array(
			'name'        => 'get_product',
			'title'       => 'Get product details',
			'description' => 'Get one product by numeric ID or product page URL: name, price, currency, regular price, stock status, SKU, description and image.',
			'inputSchema' => array(
				'type'       => 'object',
				'properties' => array(
					'id'  => array( 'type' => 'integer', 'description' => 'Product ID, as returned by search_products.' ),
					'url' => array( 'type' => 'string', 'description' => 'Product page URL on this site.' ),
				),
				'additionalProperties' => false,
			),
		),
		array(
			'name'        => 'get_store_info',
			'title'       => 'Get store information',
			'description' => 'Get the store name, URL, contact page, about/legal page links, pricing page and external profiles.',
			'inputSchema' => array( 'type' => 'object', 'properties' => new stdClass(), 'additionalProperties' => false ),
		),
	);
	foreach ( $tools as &$tool ) {
		$tool['annotations'] = array( 'readOnlyHint' => true, 'openWorldHint' => false );
	}
	return apply_filters( 'ear_tool_definitions', $tools );
}

/**
 * Run a tool. Returns structured data, or WP_Error.
 *
 * @param string $name
 * @param array  $args
 * @return array|WP_Error
 */
function ear_run_tool( $name, array $args ) {
	switch ( $name ) {
		case 'search_products':
			if ( ! ear_has_woo() ) {
				return new WP_Error( 'ear_no_store', 'The store is not available.' );
			}
			$limit = isset( $args['limit'] ) ? max( 1, min( 50, (int) $args['limit'] ) ) : 10;
			$query = isset( $args['query'] ) ? sanitize_text_field( (string) $args['query'] ) : '';
			$q     = new WP_Query( array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				's'              => $query,
				'posts_per_page' => $limit,
				'no_found_rows'  => true,
				'orderby'        => '' === $query ? 'menu_order' : 'relevance',
				'order'          => 'ASC',
			) );
			$products = array();
			foreach ( $q->posts as $post ) {
				$product = wc_get_product( $post );
				if ( $product && $product->is_visible() ) {
					$products[] = ear_product_data( $product );
				}
			}
			return array( 'products' => $products, 'pricing_page' => ear_pricing_url() );

		case 'get_product':
			if ( ! ear_has_woo() ) {
				return new WP_Error( 'ear_no_store', 'The store is not available.' );
			}
			$id = isset( $args['id'] ) ? (int) $args['id'] : 0;
			if ( ! $id && ! empty( $args['url'] ) ) {
				$id = url_to_postid( esc_url_raw( (string) $args['url'] ) );
			}
			$product = $id ? wc_get_product( $id ) : null;
			if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_visible() ) {
				return new WP_Error( 'ear_not_found', 'No product found for that ID or URL.' );
			}
			return array( 'product' => ear_product_data( $product ) );

		case 'get_store_info':
			$info          = ear_contact_info();
			$info['pages'] = ear_key_links();
			$info['pricing_page'] = ear_pricing_url();
			$info['currency']     = ear_has_woo() ? get_woocommerce_currency() : null;
			return $info;
	}
	return new WP_Error( 'ear_unknown_tool', 'Unknown tool: ' . $name );
}

/* ------------------------------------------------------------------------- */
/* MCP JSON-RPC endpoint                                                      */
/* ------------------------------------------------------------------------- */

function ear_rpc_result( $id, $result ) {
	return array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result );
}

function ear_rpc_error( $id, $code, $message ) {
	return array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $code, 'message' => $message ) );
}

/**
 * Handle one JSON-RPC message. Returns null for notifications.
 *
 * @param mixed $msg
 * @return array|null
 */
function ear_mcp_handle( $msg ) {
	if ( ! is_array( $msg ) || ( $msg['jsonrpc'] ?? '' ) !== '2.0' || empty( $msg['method'] ) || ! is_string( $msg['method'] ) ) {
		return ear_rpc_error( $msg['id'] ?? null, -32600, 'Invalid Request' );
	}
	$is_notification = ! array_key_exists( 'id', $msg );
	$id              = $msg['id'] ?? null;
	$params          = isset( $msg['params'] ) && is_array( $msg['params'] ) ? $msg['params'] : array();

	if ( $is_notification ) {
		return null; // notifications/initialized, notifications/cancelled, ...
	}

	switch ( $msg['method'] ) {
		case 'initialize':
			$requested = $params['protocolVersion'] ?? '';
			return ear_rpc_result( $id, array(
				'protocolVersion' => in_array( $requested, EAR_MCP_PROTOCOL_VERSIONS, true ) ? $requested : EAR_MCP_PROTOCOL_VERSIONS[0],
				'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
				'serverInfo'      => array(
					'name'    => ear_server_name(),
					'title'   => get_bloginfo( 'name' ) . ' store',
					'version' => EAR_VERSION,
				),
				'instructions'    => 'Read-only tools for the ' . get_bloginfo( 'name' ) . ' store: search products, get prices and product details, and find contact and policy pages. Purchases are made on the website.',
			) );

		case 'ping':
			return ear_rpc_result( $id, new stdClass() );

		case 'tools/list':
			return ear_rpc_result( $id, array( 'tools' => ear_tool_definitions() ) );

		case 'tools/call':
			$name = isset( $params['name'] ) ? (string) $params['name'] : '';
			if ( ! in_array( $name, wp_list_pluck( ear_tool_definitions(), 'name' ), true ) ) {
				return ear_rpc_error( $id, -32602, 'Unknown tool: ' . $name );
			}
			$args = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();
			$data = ear_run_tool( $name, $args );
			if ( is_wp_error( $data ) ) {
				return ear_rpc_result( $id, array(
					'content' => array( array( 'type' => 'text', 'text' => $data->get_error_message() ) ),
					'isError' => true,
				) );
			}
			return ear_rpc_result( $id, array(
				'content'           => array( array( 'type' => 'text', 'text' => wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) ),
				'structuredContent' => $data,
				'isError'           => false,
			) );
	}
	return ear_rpc_error( $id, -32601, 'Method not found: ' . $msg['method'] );
}

function ear_server_name() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	// Reverse-DNS name, e.g. "info.erectin/store".
	return apply_filters( 'ear_server_name', implode( '.', array_reverse( explode( '.', (string) $host ) ) ) . '/store' );
}

add_action( 'rest_api_init', static function () {
	register_rest_route( 'erectin/v1', '/mcp', array(
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true', // Public, read-only catalogue data.
			'callback'            => static function ( WP_REST_Request $request ) {
				$body = json_decode( $request->get_body(), true );
				if ( null === $body && JSON_ERROR_NONE !== json_last_error() ) {
					return new WP_REST_Response( ear_rpc_error( null, -32700, 'Parse error' ), 400 );
				}
				if ( is_array( $body ) && ear_array_is_list( $body ) && $body ) {
					$out = array_values( array_filter( array_map( 'ear_mcp_handle', $body ) ) );
					return $out ? new WP_REST_Response( $out, 200 ) : new WP_REST_Response( null, 202 );
				}
				$out = ear_mcp_handle( $body );
				return null === $out ? new WP_REST_Response( null, 202 ) : new WP_REST_Response( $out, 200 );
			},
		),
		array(
			// No server-initiated stream: GET is not supported (per Streamable HTTP spec).
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function () {
				$r = new WP_REST_Response( array( 'message' => 'POST JSON-RPC messages to this MCP endpoint. Server card: ' . home_url( '/.well-known/mcp/server-card.json' ) ), 405 );
				$r->header( 'Allow', 'POST' );
				return $r;
			},
		),
	) );
} );

/** array_is_list() for PHP < 8.1. */
function ear_array_is_list( array $a ) {
	return function_exists( 'array_is_list' ) ? array_is_list( $a ) : array_keys( $a ) === range( 0, count( $a ) - 1 );
}

/* ------------------------------------------------------------------------- */
/* Server Card                                                                */
/* ------------------------------------------------------------------------- */

function ear_server_card() {
	$card = array(
		'$schema'         => 'https://static.modelcontextprotocol.io/schemas/mcp-server-card/v1.json',
		'version'         => '1.0',
		'protocolVersion' => EAR_MCP_PROTOCOL_VERSIONS[0],
		'name'            => ear_server_name(),
		'title'           => get_bloginfo( 'name' ) . ' store',
		'description'     => 'Read-only MCP server for the ' . get_bloginfo( 'name' ) . ' online store: product search, prices and store information.',
		'serverInfo'      => array(
			'name'    => ear_server_name(),
			'title'   => get_bloginfo( 'name' ) . ' store',
			'version' => EAR_VERSION,
		),
		'websiteUrl'      => home_url( '/' ),
		'endpoint'        => ear_mcp_endpoint(),
		'transport'       => array(
			'type'     => 'streamable-http',
			'endpoint' => ear_mcp_endpoint(),
		),
		'remotes'         => array(
			array( 'type' => 'streamable-http', 'url' => ear_mcp_endpoint() ),
		),
		'capabilities'    => array(
			'tools' => array( 'listChanged' => false ),
		),
		'authentication'  => array( 'required' => false, 'schemes' => array() ),
		'tools'           => ear_tool_definitions(),
	);
	if ( $icon = get_site_icon_url( 512 ) ) {
		$card['iconUrl'] = $icon;
	}
	return apply_filters( 'ear_server_card', $card );
}

/** Serve /.well-known/mcp/server-card.json (and /.well-known/mcp.json as an alias). */
add_action( 'parse_request', static function () {
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = '/' . ltrim( (string) $path, '/' );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $home && '/' !== $home && 0 === strpos( $path, rtrim( $home, '/' ) ) ) {
		$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
	}
	if ( ! in_array( rtrim( $path, '/' ), array( '/.well-known/mcp/server-card.json', '/.well-known/mcp.json' ), true ) ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Access-Control-Allow-Origin: *' );
	header( 'Cache-Control: public, max-age=3600' );
	echo wp_json_encode( ear_server_card(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}, 0 );

// Let browser-based agents call the MCP endpoint from other origins.
add_filter( 'rest_pre_serve_request', static function ( $served, $result, $request ) {
	if ( 0 === strpos( $request->get_route(), '/erectin/v1/mcp' ) ) {
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Access-Control-Allow-Headers: Content-Type, Accept, Mcp-Session-Id, Mcp-Protocol-Version' );
		header( 'Access-Control-Allow-Methods: POST, GET, OPTIONS' );
	}
	return $served;
}, 10, 3 );
