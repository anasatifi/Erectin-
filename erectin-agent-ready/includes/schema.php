<?php
/**
 * Fix 3 (Offer schema with price + currency on the homepage) and
 * Fix 6 (Organization with sameAs links).
 *
 * Output is server-rendered JSON-LD, so agents see it without running JavaScript.
 */
defined( 'ABSPATH' ) || exit;

/** @return array Organization node. */
function ear_organization_node() {
	$node = array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#organization' ),
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);
	$logo_id = get_theme_mod( 'custom_logo' );
	if ( $logo_id && ( $logo = wp_get_attachment_url( $logo_id ) ) ) {
		$node['logo'] = $logo;
	} elseif ( $icon = get_site_icon_url( 512 ) ) {
		$node['logo'] = $icon;
	}
	$contact = ear_contact_info();
	if ( $contact['contact_url'] || $contact['email'] ) {
		$point = array( '@type' => 'ContactPoint', 'contactType' => 'customer service' );
		if ( $contact['contact_url'] ) {
			$point['url'] = $contact['contact_url'];
		}
		if ( $contact['email'] ) {
			$point['email'] = $contact['email'];
		}
		$node['contactPoint'] = $point;
	}
	$same_as = ear_same_as();
	if ( $same_as ) {
		$node['sameAs'] = $same_as;
	}
	return apply_filters( 'ear_organization_node', $node );
}

/** @return array|null ItemList of products with Offers, for the homepage. */
function ear_product_list_node() {
	$items = array();
	foreach ( ear_products() as $i => $product ) {
		$d = ear_product_data( $product );
		if ( null === $d['price'] ) {
			continue;
		}
		$item = array(
			'@type'  => 'Product',
			'@id'    => $d['url'] . '#product',
			'name'   => $d['name'],
			'url'    => $d['url'],
			'offers' => array(
				'@type'         => 'Offer',
				'price'         => $d['price'],
				'priceCurrency' => $d['currency'],
				'availability'  => $d['in_stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'url'           => $d['url'],
				'seller'        => array( '@id' => home_url( '/#organization' ) ),
			),
		);
		if ( $d['sku'] ) {
			$item['sku'] = $d['sku'];
		}
		if ( $d['image'] ) {
			$item['image'] = $d['image'];
		}
		if ( $d['description'] ) {
			$item['description'] = $d['description'];
		}
		$items[] = array( '@type' => 'ListItem', 'position' => count( $items ) + 1, 'item' => $item );
	}
	if ( ! $items ) {
		return null;
	}
	return array(
		'@type'           => 'ItemList',
		'@id'             => home_url( '/#products' ),
		'name'            => get_bloginfo( 'name' ) . ' products and prices',
		'url'             => ear_pricing_url() ? ear_pricing_url() : home_url( '/' ),
		'itemListElement' => $items,
	);
}

add_action( 'wp_head', static function () {
	$graph = array( ear_organization_node() );
	if ( is_front_page() ) {
		$list = ear_product_list_node();
		if ( $list ) {
			$graph[] = $list;
		}
	}
	echo "\n<script type=\"application/ld+json\" id=\"ear-schema\">"
		. wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG )
		. "</script>\n";
}, 20 );

/*
 * SEO plugins print their own Organization node. Add the same sameAs links to
 * it so every Organization node on the page agrees.
 */
$ear_merge_same_as = static function ( $data ) {
	$same_as = ear_same_as();
	if ( $same_as && is_array( $data ) ) {
		$existing       = isset( $data['sameAs'] ) ? (array) $data['sameAs'] : array();
		$data['sameAs'] = array_values( array_unique( array_merge( $existing, $same_as ) ) );
	}
	return $data;
};
add_filter( 'wpseo_schema_organization', $ear_merge_same_as );   // Yoast SEO.
add_filter( 'rank_math/json_ld', static function ( $data ) use ( $ear_merge_same_as ) {  // Rank Math.
	foreach ( (array) $data as $key => $node ) {
		if ( is_array( $node ) && isset( $node['@type'] ) && array_intersect( (array) $node['@type'], array( 'Organization', 'Corporation', 'OnlineStore', 'Store' ) ) ) {
			$data[ $key ] = $ear_merge_same_as( $node );
		}
	}
	return $data;
}, 99 );
