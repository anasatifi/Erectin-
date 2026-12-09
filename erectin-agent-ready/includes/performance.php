<?php
/**
 * Page speed and landmarks, applied to the rendered page:
 * - the LCP image loads eagerly with fetchpriority="high" and a preload,
 *   and lazy-load plugins (LiteSpeed Cache etc.) are told to skip it;
 * - a <main> landmark and a #content target for the "Skip to content" link.
 * Disable with: add_filter( 'ear_fix_lcp', '__return_false' ) / add_filter( 'ear_fix_landmarks', '__return_false' ).
 */
defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', static function () {
	if ( ! ear_is_frontend_page() ) {
		return;
	}
	// Started after LiteSpeed's own buffer, so this runs before its lazy-load pass.
	ob_start( static function ( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<body' ) ) {
			return $html;
		}
		foreach ( headers_list() as $header ) {
			if ( 0 === stripos( $header, 'content-type:' ) && false === stripos( $header, 'text/html' ) ) {
				return $html;
			}
		}
		if ( apply_filters( 'ear_fix_lcp', true ) ) {
			list( $html, $preload ) = ear_prioritize_lcp_image( $html );
			if ( $preload && false === stripos( $html, 'rel="preload" as="image"' ) ) {
				$html = preg_replace( '~</head>~i', $preload . "\n</head>", $html, 1 );
			}
		}
		if ( apply_filters( 'ear_fix_landmarks', true ) ) {
			$html = ear_add_main_landmark( $html );
		}
		return $html;
	} );
}, 2 );
