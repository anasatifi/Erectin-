<?php
/**
 * Fix 3 (Offer schema with price + currency on the homepage, with each
 * product's real WooCommerce rating and latest reviews, and the store's
 * shipping and return policy on each Offer) and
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

/**
 * aggregateRating and review for a product, built only from its real,
 * approved WooCommerce reviews. Nothing is added when it has none.
 *
 * @param array $d       Output of ear_product_data().
 * @param array $reviews Each: author, rating (1-5), date (Y-m-d), body.
 * @return array
 */
function ear_rating_fields( array $d, array $reviews ) {
	if ( empty( $d['rating_count'] ) || empty( $d['rating'] ) ) {
		return array();
	}
	$fields = array(
		'aggregateRating' => array(
			'@type'       => 'AggregateRating',
			'ratingValue' => round( (float) $d['rating'], 2 ),
			'bestRating'  => 5,
			'worstRating' => 1,
			'ratingCount' => (int) $d['rating_count'],
			'reviewCount' => max( (int) $d['review_count'], count( $reviews ) ),
		),
	);
	$items = array();
	foreach ( $reviews as $r ) {
		if ( empty( $r['rating'] ) || '' === trim( (string) $r['author'] ) ) {
			continue;
		}
		$item = array(
			'@type'        => 'Review',
			'author'       => array( '@type' => 'Person', 'name' => $r['author'] ),
			'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => (int) $r['rating'], 'bestRating' => 5, 'worstRating' => 1 ),
		);
		if ( ! empty( $r['date'] ) ) {
			$item['datePublished'] = $r['date'];
		}
		if ( ! empty( $r['body'] ) ) {
			$item['reviewBody'] = $r['body'];
		}
		$items[] = $item;
	}
	if ( $items ) {
		$fields['review'] = $items;
	}
	return $fields;
}

/**
 * The latest approved, rated WooCommerce reviews of a product.
 *
 * @param int $product_id
 * @param int $limit
 * @return array
 */
function ear_product_reviews( $product_id, $limit = 3 ) {
	$comments = get_comments( array(
		'post_id'  => $product_id,
		'status'   => 'approve',
		'type'     => 'review',
		'number'   => $limit,
		'orderby'  => 'comment_date_gmt',
		'order'    => 'DESC',
		'meta_key' => 'rating',
	) );
	$out = array();
	foreach ( $comments as $c ) {
		$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
		if ( $rating < 1 || $rating > 5 ) {
			continue;
		}
		$out[] = array(
			'author' => wp_strip_all_tags( $c->comment_author ),
			'rating' => $rating,
			'date'   => mysql2date( 'Y-m-d', $c->comment_date ),
			'body'   => wp_trim_words( wp_strip_all_tags( $c->comment_content ), 60 ),
		);
	}
	return $out;
}

/**
 * hasMerchantReturnPolicy and shippingDetails for every Offer on the homepage.
 * The defaults repeat what Rank Math prints on each product page (one policy
 * for the whole store); change them with the `ear_offer_policy` filter, or
 * return an empty array to leave them out.
 *
 * @return array
 */
function ear_offer_policy_fields() {
	$p = apply_filters( 'ear_offer_policy', array(
		'countries'        => array( 'MA', 'SA', 'AE', 'QA', 'KW', 'BH', 'OM', 'EG', 'US', 'FR' ),
		'currency'         => 'USD',
		'shipping_rate'    => '17',
		'handling_days'    => array( 1, 2 ),
		'transit_days'     => array( 7, 10 ),
		'return_days'      => 14,
		'return_method'    => 'https://schema.org/ReturnByMail',
		'return_fees'      => 'https://schema.org/ReturnShippingFees',
		'return_fee_value' => '17',
	) );
	if ( empty( $p ) || empty( $p['countries'] ) ) {
		return array();
	}
	$money = static function ( $value ) use ( $p ) {
		return array( '@type' => 'MonetaryAmount', 'value' => (string) $value, 'currency' => $p['currency'] );
	};
	$days = static function ( array $range ) {
		return array( '@type' => 'QuantitativeValue', 'minValue' => (int) $range[0], 'maxValue' => (int) $range[1], 'unitCode' => 'd' );
	};
	$return = array(
		'@type'                => 'MerchantReturnPolicy',
		'applicableCountry'    => $p['countries'],
		'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
		'merchantReturnDays'   => (int) $p['return_days'],
		'returnMethod'         => $p['return_method'],
		'returnFees'           => $p['return_fees'],
	);
	if ( 'https://schema.org/ReturnShippingFees' === $p['return_fees'] ) {
		$return['returnShippingFeesAmount'] = $money( $p['return_fee_value'] );
	}
	return array(
		'shippingDetails'         => array(
			'@type'               => 'OfferShippingDetails',
			'shippingRate'        => $money( $p['shipping_rate'] ),
			'shippingDestination' => array( '@type' => 'DefinedRegion', 'addressCountry' => $p['countries'] ),
			'deliveryTime'        => array(
				'@type'        => 'ShippingDeliveryTime',
				'handlingTime' => $days( $p['handling_days'] ),
				'transitTime'  => $days( $p['transit_days'] ),
			),
		),
		'hasMerchantReturnPolicy' => $return,
	);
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
			) + ear_offer_policy_fields(),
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
		if ( ! empty( $d['rating_count'] ) ) {
			$item += ear_rating_fields( $d, ear_product_reviews( $d['id'] ) );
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
