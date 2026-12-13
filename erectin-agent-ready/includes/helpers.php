<?php
defined( 'ABSPATH' ) || exit;

/**
 * First published page matching one of the given slugs.
 *
 * @param string[] $slugs
 * @return WP_Post|null
 */
function ear_find_page( array $slugs ) {
	foreach ( $slugs as $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $page && 'publish' === $page->post_status ) {
			return $page;
		}
	}
	return null;
}

/** True when WooCommerce is active. */
function ear_has_woo() {
	return function_exists( 'wc_get_products' );
}

/**
 * Products to expose to agents (homepage schema, Markdown view, MCP tools).
 *
 * @param array $args Extra wc_get_products() args.
 * @return WC_Product[]
 */
function ear_products( array $args = array() ) {
	if ( ! ear_has_woo() ) {
		return array();
	}
	$defaults = array(
		'status'     => 'publish',
		'visibility' => 'catalog',
		'limit'      => (int) apply_filters( 'ear_product_limit', 12 ),
		'orderby'    => 'menu_order',
		'order'      => 'ASC',
	);
	return wc_get_products( array_merge( $defaults, $args ) );
}

/**
 * Plain, JSON-friendly representation of a product.
 *
 * @param WC_Product $product
 * @return array
 */
function ear_product_data( $product ) {
	$currency = get_woocommerce_currency();
	$price    = $product->get_price();
	return array(
		'id'            => $product->get_id(),
		'name'          => wp_strip_all_tags( $product->get_name() ),
		'url'           => get_permalink( $product->get_id() ),
		'sku'           => $product->get_sku(),
		'price'         => '' === $price ? null : wc_format_decimal( $price, wc_get_price_decimals() ),
		'regular_price' => '' === $product->get_regular_price() ? null : wc_format_decimal( $product->get_regular_price(), wc_get_price_decimals() ),
		'currency'      => $currency,
		'in_stock'      => $product->is_in_stock(),
		'description'   => wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : wp_trim_words( $product->get_description(), 60 ) ),
		'image'         => $product->get_image_id() ? wp_get_attachment_url( $product->get_image_id() ) : null,
		'rating'        => (float) $product->get_average_rating(),
		'rating_count'  => (int) $product->get_rating_count(),
		'review_count'  => (int) $product->get_review_count(),
	);
}

/** URL of the page that lists prices (the WooCommerce shop page, else a /pricing page). */
function ear_pricing_url() {
	$url = '';
	if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
		$url = get_permalink( wc_get_page_id( 'shop' ) );
	} elseif ( $page = ear_find_page( array( 'pricing', 'prices', 'shop' ) ) ) {
		$url = get_permalink( $page );
	}
	return apply_filters( 'ear_pricing_url', $url );
}

/** Contact details for agents. */
function ear_contact_info() {
	$contact = ear_find_page( array( 'contact', 'contact-us' ) );
	return apply_filters( 'ear_contact_info', array(
		'name'        => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'contact_url' => $contact ? get_permalink( $contact ) : null,
		'email'       => defined( 'EAR_CONTACT_EMAIL' ) ? EAR_CONTACT_EMAIL : null,
		'same_as'     => ear_same_as(),
	) );
}

/** Is this a normal front-end page request (not admin, REST, feed, AJAX, cron)? */
function ear_is_frontend_page() {
	return ! is_admin()
		&& ! wp_doing_ajax()
		&& ! wp_doing_cron()
		&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		&& ! is_feed()
		&& ! is_robots();
}
