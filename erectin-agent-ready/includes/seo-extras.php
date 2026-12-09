<?php
/**
 * Small, safe SEO extras:
 * - images with an empty alt text get one (product name, else the image title),
 *   for image search and accessibility;
 * - WordPress's emoji script is removed (one request and inline JS less on every page).
 * Disable with: add_filter( 'ear_seo_extras', '__return_false' );
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
	if ( ! apply_filters( 'ear_seo_extras', true ) ) {
		return;
	}

	// Alt text for attachment images (covers WooCommerce product images and galleries).
	add_filter( 'wp_get_attachment_image_attributes', static function ( $attr, $attachment ) {
		if ( isset( $attr['alt'] ) && '' !== trim( $attr['alt'] ) ) {
			return $attr;
		}
		$alt    = '';
		$parent = $attachment->post_parent ? get_post( $attachment->post_parent ) : null;
		if ( $parent && 'product' === $parent->post_type ) {
			$alt = get_the_title( $parent );
		} elseif ( is_singular( 'product' ) ) {
			$alt = get_the_title( get_queried_object_id() );
		}
		if ( '' === $alt ) {
			$title = get_the_title( $attachment );
			// Skip camera/file names like "IMG_2045" or "photo-1".
			if ( $title && ! preg_match( '/^(img|dsc|image|photo|screenshot|whatsapp)[\s_\-]*\d*/i', $title ) && ! preg_match( '/^[\w\-]*\d{3,}[\w\-]*$/', $title ) ) {
				$alt = $title;
			}
		}
		if ( '' !== $alt ) {
			$attr['alt'] = wp_strip_all_tags( $alt );
		}
		return $attr;
	}, 20, 2 );

	// Emoji detection script and styles.
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' ); // WP 6.4+.
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );
