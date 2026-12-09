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

echo $fail ? "\n$fail failed\n" : "\nall passed\n"; exit( $fail ? 1 : 0 );
