<?php
/**
 * Fix 3 (Offer schema with price + currency on the homepage) and
 * Fix 6 (Organization with sameAs links), plus the official-brand signals:
 * a Brand node, and brand/manufacturer on every Product (ours, Rank Math's
 * and WooCommerce's), all pointing at this site.
 *
 * Output is server-rendered JSON-LD, so agents see it without running JavaScript.
 */
defined( 'ABSPATH' ) || exit;

/** @return array Organization node. */
function ear_organization_node() {
	$node = array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#organization' ),
		'name'  => ear_brand_name(),
		'url'   => home_url( '/' ),
		'brand' => ear_brand_node(),
	);
	if ( $alt = ear_brand_alternate_names() ) {
		$node['alternateName'] = $alt;
	}
	if ( $desc = ear_brand_description() ) {
		$node['description'] = $desc;
	}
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
			'brand'        => ear_brand_node(),
			'manufacturer' => array( '@id' => home_url( '/#organization' ) ),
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
	// With Rank Math or Yoast active, their Organization node is enriched below
	// instead of printing a second one.
	$graph = ear_seo_plugin_active() ? array( ear_brand_node() ) : array( ear_organization_node() );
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

/**
 * Add our brand data to an Organization or Product node printed by another plugin.
 *
 * @param array $node
 * @return array
 */
function ear_enrich_node( $node ) {
	if ( ! is_array( $node ) || empty( $node['@type'] ) ) {
		return $node;
	}
	$types = (array) $node['@type'];

	if ( array_intersect( $types, array( 'Organization', 'Corporation', 'OnlineStore', 'Store', 'OnlineBusiness' ) ) ) {
		$same_as = ear_same_as();
		if ( $same_as ) {
			$existing       = isset( $node['sameAs'] ) ? (array) $node['sameAs'] : array();
			$node['sameAs'] = array_values( array_unique( array_merge( $existing, $same_as ) ) );
		}
		$node['brand'] = ear_brand_node();
		if ( empty( $node['alternateName'] ) && ( $alt = ear_brand_alternate_names() ) ) {
			$node['alternateName'] = $alt;
		}
		if ( empty( $node['description'] ) && ( $desc = ear_brand_description() ) ) {
			$node['description'] = $desc;
		}
	}

	if ( in_array( 'Product', $types, true ) ) {
		$brand = isset( $node['brand'] ) ? $node['brand'] : null;
		$name  = is_array( $brand ) ? ( $brand['name'] ?? '' ) : (string) $brand;
		// Unify variants such as "Erectin capsules" into the one Brand entity.
		if ( '' === $name || false !== stripos( $name, ear_brand_name() ) ) {
			$node['brand'] = ear_brand_node();
		}
		if ( empty( $node['manufacturer'] ) ) {
			$node['manufacturer'] = array( '@id' => home_url( '/#organization' ) );
		}
	}
	return $node;
}

add_filter( 'wpseo_schema_organization', 'ear_enrich_node' );   // Yoast SEO.
add_filter( 'wpseo_schema_product', 'ear_enrich_node' );
add_filter( 'woocommerce_structured_data_product', 'ear_enrich_node' ); // WooCommerce's own Product schema.
add_filter( 'rank_math/json_ld', static function ( $data ) {   // Rank Math (all nodes, incl. WooCommerce product).
	foreach ( (array) $data as $key => $node ) {
		$data[ $key ] = ear_enrich_node( $node );
	}
	return $data;
}, 99 );
