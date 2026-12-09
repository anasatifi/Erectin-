<?php
/**
 * Fix 5: Content-Signal directive in robots.txt (https://contentsignals.org).
 *
 * WordPress only generates robots.txt when no physical robots.txt file exists
 * in the web root. If one exists, add the line there by hand (see README.md).
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'robots_txt', static function ( $output ) {
	$signal = trim( (string) ear_content_signal() );
	if ( '' === $signal || false !== stripos( $output, 'Content-Signal:' ) ) {
		return $output;
	}

	$block = "# Content signals: how content on this site may be used.\n"
		. "# search: building a search index and showing links/snippets.\n"
		. "# ai-input: using content as input to AI answers (RAG, grounding).\n"
		. "# ai-train: training or fine-tuning AI models.\n"
		. 'Content-Signal: ' . $signal . "\n";

	// Place the directive inside the "User-agent: *" group if there is one.
	if ( preg_match( '/^User-agent:\s*\*\s*$/mi', $output, $m, PREG_OFFSET_CAPTURE ) ) {
		$pos = $m[0][1] + strlen( $m[0][0] );
		return substr( $output, 0, $pos ) . "\n" . $block . ltrim( substr( $output, $pos ), "\r\n" );
	}
	return "User-agent: *\n" . $block . "\n" . $output;
}, 99 );
