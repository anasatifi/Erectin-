<?php
/**
 * Fix 3 (link a pricing page) and Fix 4 (link about, contact and legal pages).
 *
 * Prints a small server-rendered "site information" nav at the end of every
 * page, linking whichever of these pages exist and are published.
 */
defined( 'ABSPATH' ) || exit;

/** @return array<string,string> label => URL, only for pages that exist. */
function ear_key_links() {
	$links = array();

	if ( $about = ear_find_page( array( 'about', 'about-us', 'our-story', 'who-we-are' ) ) ) {
		$links[ ear_label( 'About' ) ] = get_permalink( $about );
	}
	if ( $pricing = ear_pricing_url() ) {
		$links[ ear_label( 'Prices' ) ] = $pricing;
	}
	if ( $contact = ear_find_page( array( 'contact', 'contact-us' ) ) ) {
		$links[ ear_label( 'Contact' ) ] = get_permalink( $contact );
	}
	if ( $privacy = get_privacy_policy_url() ) {
		$links[ ear_label( 'Privacy Policy' ) ] = $privacy;
	}
	$terms_id = function_exists( 'wc_terms_and_conditions_page_id' ) ? wc_terms_and_conditions_page_id() : 0;
	if ( $terms_id && 'publish' === get_post_status( $terms_id ) ) {
		$links[ ear_label( 'Terms & Conditions' ) ] = get_permalink( $terms_id );
	} elseif ( $terms = ear_find_page( array( 'terms', 'terms-and-conditions', 'terms-of-service' ) ) ) {
		$links[ ear_label( 'Terms & Conditions' ) ] = get_permalink( $terms );
	}
	if ( $refund = ear_find_page( array( 'refund-policy', 'refund_returns', 'returns', 'shipping-returns' ) ) ) {
		$links[ ear_label( 'Refunds & Returns' ) ] = get_permalink( $refund );
	}

	return apply_filters( 'ear_key_links', $links );
}

add_action( 'wp_footer', static function () {
	$links = ear_key_links();
	if ( ! $links ) {
		return;
	}
	echo "\n<nav class=\"ear-site-info\" aria-label=\"" . esc_attr( ear_label( 'Site information' ) ) . "\" style=\"text-align:center;font-size:14px;padding:16px 12px;line-height:2\">";
	$items = array();
	foreach ( $links as $label => $url ) {
		$items[] = '<a href="' . esc_url( $url ) . '" style="margin:0 10px">' . esc_html( $label ) . '</a>';
	}
	echo implode( '', $items ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	echo "</nav>\n";
}, 5 );
