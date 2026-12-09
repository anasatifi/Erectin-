<?php
/**
 * Fix 7: serve Markdown when an agent asks for it.
 *
 *   curl -H 'Accept: text/markdown' https://erectin.info/
 *   https://erectin.info/?format=markdown   (same thing, for clients that cannot set headers)
 *
 * HTML responses get "Vary: Accept" so page caches keep the two apart.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Does the Accept header prefer Markdown over HTML?
 *
 * @param string $accept
 * @return bool
 */
function ear_wants_markdown( $accept ) {
	$best = array( 'md' => 0.0, 'html' => 0.0 );
	foreach ( explode( ',', strtolower( (string) $accept ) ) as $part ) {
		$bits = array_map( 'trim', explode( ';', $part ) );
		$type = array_shift( $bits );
		$q    = 1.0;
		foreach ( $bits as $param ) {
			if ( 0 === strpos( $param, 'q=' ) ) {
				$q = (float) substr( $param, 2 );
			}
		}
		if ( in_array( $type, array( 'text/markdown', 'text/x-markdown' ), true ) ) {
			$best['md'] = max( $best['md'], $q );
		} elseif ( in_array( $type, array( 'text/html', 'application/xhtml+xml' ), true ) ) {
			$best['html'] = max( $best['html'], $q );
		}
	}
	return $best['md'] > 0 && $best['md'] >= $best['html'];
}

function ear_markdown_requested() {
	if ( isset( $_GET['format'] ) && in_array( strtolower( sanitize_key( wp_unslash( $_GET['format'] ) ) ), array( 'md', 'markdown' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return true;
	}
	return ear_wants_markdown( isset( $_SERVER['HTTP_ACCEPT'] ) ? wp_unslash( $_SERVER['HTTP_ACCEPT'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

/** Markdown for one product: price, availability, link. */
function ear_product_markdown_line( $product ) {
	$d    = ear_product_data( $product );
	$line = '- [' . $d['name'] . '](' . $d['url'] . ')';
	if ( null !== $d['price'] ) {
		$line .= ' — ' . $d['price'] . ' ' . $d['currency'];
		if ( $d['regular_price'] && $d['regular_price'] !== $d['price'] ) {
			$line .= ' (' . ear_label( 'regular' ) . ' ' . $d['regular_price'] . ' ' . $d['currency'] . ')';
		}
	}
	$line .= $d['in_stock'] ? '' : ' — ' . ear_label( 'out of stock' );
	return $line;
}

/** Rendered post content as Markdown. */
function ear_post_markdown( WP_Post $post ) {
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	setup_postdata( $post );
	$html = apply_filters( 'the_content', get_the_content( null, false, $post ) );
	wp_reset_postdata();
	return ear_html_to_markdown( $html, home_url( '/' ) );
}

/** Build the Markdown document for the current request. */
function ear_build_markdown() {
	$url   = home_url( add_query_arg( array() ) );
	$url   = remove_query_arg( 'format', $url );
	$parts = array();

	if ( is_front_page() ) {
		$parts[] = '# ' . get_bloginfo( 'name' );
		if ( get_bloginfo( 'description' ) ) {
			$parts[] = get_bloginfo( 'description' );
		}
		$front_id = (int) get_option( 'page_on_front' );
		if ( 'page' === get_option( 'show_on_front' ) && $front_id && ( $front = get_post( $front_id ) ) ) {
			$parts[] = ear_post_markdown( $front );
		}
		$products = ear_products();
		if ( $products ) {
			$lines = array( '## ' . ear_label( 'Products and prices' ), '' );
			foreach ( $products as $product ) {
				$lines[] = ear_product_markdown_line( $product );
			}
			if ( ear_pricing_url() ) {
				$lines[] = '';
				$lines[] = ear_label( 'Full catalogue' ) . ': ' . ear_pricing_url();
			}
			$parts[] = implode( "\n", $lines );
		}
	} elseif ( is_singular() ) {
		$post    = get_queried_object();
		$parts[] = '# ' . wp_strip_all_tags( get_the_title( $post ) );
		if ( 'product' === $post->post_type && ear_has_woo() && ( $product = wc_get_product( $post->ID ) ) ) {
			$d    = ear_product_data( $product );
			$meta = array();
			if ( null !== $d['price'] ) {
				$meta[] = '- ' . ear_label( 'Price' ) . ': ' . $d['price'] . ' ' . $d['currency'];
			}
			$meta[] = '- ' . ear_label( 'Availability' ) . ': ' . ear_label( $d['in_stock'] ? 'in stock' : 'out of stock' );
			if ( $d['sku'] ) {
				$meta[] = '- SKU: ' . $d['sku'];
			}
			$parts[] = implode( "\n", $meta );
			if ( $product->get_short_description() ) {
				$parts[] = ear_html_to_markdown( $product->get_short_description(), home_url( '/' ) );
			}
		}
		$parts[] = ear_post_markdown( $post );
	} elseif ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ) {
		$parts[] = '# ' . wp_strip_all_tags( function_exists( 'woocommerce_page_title' ) ? woocommerce_page_title( false ) : get_the_archive_title() );
		$lines   = array();
		global $wp_query;
		foreach ( $wp_query->posts as $p ) {
			if ( $product = wc_get_product( $p ) ) {
				$lines[] = ear_product_markdown_line( $product );
			}
		}
		$parts[] = implode( "\n", $lines );
	} else {
		$parts[] = '# ' . wp_strip_all_tags( wp_get_document_title() );
		global $wp_query;
		$lines = array();
		foreach ( $wp_query->posts as $p ) {
			$lines[] = '- [' . wp_strip_all_tags( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ')';
		}
		$parts[] = implode( "\n", $lines );
	}

	$links = ear_key_links();
	if ( $links ) {
		$lines = array( '## ' . ear_label( 'Site information' ), '' );
		foreach ( $links as $label => $link ) {
			$lines[] = '- [' . $label . '](' . $link . ')';
		}
		$parts[] = implode( "\n", $lines );
	}

	$front_matter = "---\ntitle: " . wp_json_encode( wp_strip_all_tags( wp_get_document_title() ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\nurl: " . $url . "\nlang: " . get_bloginfo( 'language' ) . "\n---\n\n";
	$body         = implode( "\n\n", array_filter( array_map( 'trim', $parts ) ) ) . "\n";
	return apply_filters( 'ear_markdown', $front_matter . preg_replace( "/\n{3,}/", "\n\n", $body ) );
}

/**
 * Never let a page cache store the Markdown version of a page: it shares the
 * page's URL, so a cached copy would be served to browsers and search engines.
 */
function ear_markdown_no_store() {
	do_action( 'litespeed_control_set_nocache', 'Markdown response' ); // LiteSpeed Cache plugin.
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // WP Rocket, W3TC, WP Super Cache, etc.
	}
	if ( ! headers_sent() ) {
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'CDN-Cache-Control: no-store' );
	}
}

add_action( 'template_redirect', static function () {
	if ( ! ear_is_frontend_page() || is_404() ) {
		return;
	}
	header( 'Vary: Accept', false );
	if ( ! ear_markdown_requested() || post_password_required() ) {
		return;
	}
	$markdown = ear_build_markdown();
	status_header( 200 );
	ear_markdown_no_store();
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'X-Markdown-Tokens: ' . (int) ceil( strlen( $markdown ) / 4 ) );
	echo $markdown; // phpcs:ignore WordPress.Security.EscapeOutput -- plain-text response.
	exit;
}, 0 );

// Advertise the Markdown version in HTML.
add_action( 'wp_head', static function () {
	if ( ! ear_is_frontend_page() || is_404() ) {
		return;
	}
	$url = add_query_arg( 'format', 'markdown', home_url( add_query_arg( array() ) ) );
	echo '<link rel="alternate" type="text/markdown" href="' . esc_url( $url ) . "\" />\n";
}, 2 );
