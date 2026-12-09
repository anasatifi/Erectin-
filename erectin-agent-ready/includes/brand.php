<?php
/**
 * Brand identity: who this site is, for search engines and AI engines.
 * Override any value in wp-config.php (see README.md).
 */
defined( 'ABSPATH' ) || exit;

function ear_brand_name() {
	return apply_filters( 'ear_brand_name', defined( 'EAR_BRAND_NAME' ) ? EAR_BRAND_NAME : 'Erectin' );
}

/** Other names people search for: the Arabic spelling, "official" variants. */
function ear_brand_alternate_names() {
	$default = array( 'إيريكتين', 'ايريكتين', 'Erectin Official', 'إيريكتين الموقع الرسمي' );
	$raw     = defined( 'EAR_BRAND_ALT_NAMES' ) ? array_map( 'trim', explode( ',', EAR_BRAND_ALT_NAMES ) ) : $default;
	return apply_filters( 'ear_brand_alternate_names', array_values( array_filter( $raw ) ) );
}

function ear_brand_description() {
	$default = 'الموقع الرسمي لعلامة Erectin (إيريكتين): كبسولات مكمّل غذائي للرجال. اطلب المنتج الأصلي مباشرة من المصدر.';
	return apply_filters( 'ear_brand_description', defined( 'EAR_BRAND_DESCRIPTION' ) ? EAR_BRAND_DESCRIPTION : $default );
}

/** schema.org Brand, embedded in full wherever it is used. */
function ear_brand_node() {
	$node = array(
		'@type' => 'Brand',
		'@id'   => home_url( '/#brand' ),
		'name'  => ear_brand_name(),
		'url'   => home_url( '/' ),
	);
	if ( $alt = ear_brand_alternate_names() ) {
		$node['alternateName'] = $alt;
	}
	$logo_id = get_theme_mod( 'custom_logo' );
	if ( $logo_id && ( $logo = wp_get_attachment_url( $logo_id ) ) ) {
		$node['logo'] = $logo;
	} elseif ( $icon = get_site_icon_url( 512 ) ) {
		$node['logo'] = $icon;
	}
	return apply_filters( 'ear_brand_node', $node );
}

/** Rank Math or Yoast prints its own Organization / WebSite schema. */
function ear_seo_plugin_active() {
	return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' );
}

/** Is the site in Arabic? */
function ear_is_arabic() {
	return 0 === strpos( get_locale(), 'ar' );
}

/** Translate a short UI label when the site is Arabic. */
function ear_label( $en ) {
	static $ar = array(
		'About'              => 'من نحن',
		'Prices'             => 'الأسعار',
		'Contact'            => 'اتصل بنا',
		'Privacy Policy'     => 'سياسة الخصوصية',
		'Terms & Conditions' => 'الشروط والأحكام',
		'Refunds & Returns'  => 'الاسترجاع والاستبدال',
		'Site information'   => 'معلومات الموقع',
		'Products and prices' => 'المنتجات والأسعار',
		'Full catalogue'     => 'جميع المنتجات',
		'Price'              => 'السعر',
		'Availability'       => 'التوفر',
		'in stock'           => 'متوفر',
		'out of stock'       => 'غير متوفر',
		'regular'            => 'السعر الأصلي',
	);
	return ( ear_is_arabic() && isset( $ar[ $en ] ) ) ? $ar[ $en ] : $en;
}
