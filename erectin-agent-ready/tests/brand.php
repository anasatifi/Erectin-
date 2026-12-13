<?php
/** Brand / schema-enrichment tests with minimal WordPress stubs. Run: php tests/brand.php */
define( 'ABSPATH', __DIR__ );
define( 'EAR_SAME_AS', 'https://www.facebook.com/erectin, not-a-url' );
function add_filter( ...$a ) {} function add_action( ...$a ) {}
function apply_filters( $h, $v ) { return $v; }
function home_url( $p = '' ) { return 'https://erectin.info' . $p; }
function get_theme_mod( $k ) { return 0; } function get_site_icon_url() { return 'https://erectin.info/icon.png'; }
function get_locale() { return 'ar'; }
function wp_http_validate_url( $u ) { return filter_var( $u, FILTER_VALIDATE_URL ) ? $u : false; }
require dirname( __DIR__ ) . '/includes/brand.php';
require dirname( __DIR__ ) . '/includes/schema.php';
function ear_same_as() { return array_values( array_filter( array_map( 'trim', explode( ',', EAR_SAME_AS ) ), 'wp_http_validate_url' ) ); }

$fail = 0;
function check( $n, $c ) { global $fail; echo ( $c ? 'ok   ' : 'FAIL ' ) . "$n\n"; $fail += $c ? 0 : 1; }

$b = ear_brand_node();
check( 'brand node', 'Brand' === $b['@type'] && 'Erectin' === $b['name'] && 'https://erectin.info/' === $b['url'] && in_array( 'إيريكتين', $b['alternateName'], true ) );

$org = ear_enrich_node( array( '@type' => 'Organization', '@id' => 'https://erectin.info/#organization', 'name' => 'Erectin', 'sameAs' => array( 'https://x.com/erectin' ) ) );
check( 'org sameAs merged, invalid dropped', array( 'https://x.com/erectin', 'https://www.facebook.com/erectin' ) === $org['sameAs'] );
check( 'org brand + description', 'Brand' === $org['brand']['@type'] && false !== strpos( $org['description'], 'الموقع الرسمي' ) );

$p = ear_enrich_node( array( '@type' => 'Product', 'name' => 'Erectin 1 month' ) );
check( 'product gets brand + manufacturer', 'Erectin' === $p['brand']['name'] && 'https://erectin.info/#organization' === $p['manufacturer']['@id'] );
$p = ear_enrich_node( array( '@type' => 'Product', 'brand' => array( '@type' => 'Brand', 'name' => 'Erectin capsules' ) ) );
check( 'brand variant unified', 'Erectin' === $p['brand']['name'] && 'https://erectin.info/#brand' === $p['brand']['@id'] );
$p = ear_enrich_node( array( '@type' => 'Product', 'brand' => array( '@type' => 'Brand', 'name' => 'Other' ) ) );
check( 'other brand left alone', 'Other' === $p['brand']['name'] );
check( 'non-schema node untouched', array( '@type' => 'WebPage', 'x' => 1 ) === ear_enrich_node( array( '@type' => 'WebPage', 'x' => 1 ) ) );
check( 'arabic label', 'من نحن' === ear_label( 'About' ) && 'Unknown' === ear_label( 'Unknown' ) );

// Ratings come only from real reviews.
check( 'no reviews -> no rating fields', array() === ear_rating_fields( array( 'rating' => 0, 'rating_count' => 0, 'review_count' => 0 ), array() ) );
$r = ear_rating_fields(
	array( 'rating' => 4.75, 'rating_count' => 4, 'review_count' => 4 ),
	array(
		array( 'author' => 'سعودي حر', 'rating' => 5, 'date' => '2026-10-01', 'body' => 'ممتاز' ),
		array( 'author' => '', 'rating' => 5, 'date' => '', 'body' => '' ),
		array( 'author' => 'Ali', 'rating' => 0, 'date' => '', 'body' => '' ),
	)
);
check( 'aggregateRating from product data', 'AggregateRating' === $r['aggregateRating']['@type'] && 4.75 === $r['aggregateRating']['ratingValue'] && 4 === $r['aggregateRating']['ratingCount'] && 4 === $r['aggregateRating']['reviewCount'] );
check( 'review list keeps only complete reviews', 1 === count( $r['review'] ) && 'سعودي حر' === $r['review'][0]['author']['name'] && 5 === $r['review'][0]['reviewRating']['ratingValue'] && '2026-10-01' === $r['review'][0]['datePublished'] );
$r = ear_rating_fields( array( 'rating' => 5, 'rating_count' => 2, 'review_count' => 2 ), array() );
check( 'rating without fetched reviews', isset( $r['aggregateRating'] ) && ! isset( $r['review'] ) );

// Shipping and return policy on every Offer.
$o = ear_offer_policy_fields();
check( 'shipping details', 'OfferShippingDetails' === $o['shippingDetails']['@type'] && '17' === $o['shippingDetails']['shippingRate']['value'] && 10 === $o['shippingDetails']['deliveryTime']['transitTime']['maxValue'] && in_array( 'SA', $o['shippingDetails']['shippingDestination']['addressCountry'], true ) );
check( 'return policy', 'MerchantReturnPolicy' === $o['hasMerchantReturnPolicy']['@type'] && 14 === $o['hasMerchantReturnPolicy']['merchantReturnDays'] && 'USD' === $o['hasMerchantReturnPolicy']['returnShippingFeesAmount']['currency'] );

echo $fail ? "\n$fail failed\n" : "\nall passed\n"; exit( $fail ? 1 : 0 );
