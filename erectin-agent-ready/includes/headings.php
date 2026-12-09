<?php
/**
 * Fix 8: exactly one <h1> per page.
 *
 * Themes and page builders often emit the site title, a hero heading and the
 * post title all as <h1>. Rather than patching each template, buffer the
 * rendered page and demote every <h1> after the first one to <h2>.
 * Disable with: add_filter( 'ear_fix_headings', '__return_false' );
 */
defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', static function () {
	if ( ! ear_is_frontend_page() || ! apply_filters( 'ear_fix_headings', true ) ) {
		return;
	}
	ob_start( static function ( $html ) {
		// Only touch HTML documents.
		foreach ( headers_list() as $header ) {
			if ( 0 === stripos( $header, 'content-type:' ) && false === stripos( $header, 'text/html' ) ) {
				return $html;
			}
		}
		return ( is_string( $html ) && ear_count_h1( $html ) > 1 ) ? ear_demote_extra_h1( $html ) : $html;
	} );
}, 1 );
