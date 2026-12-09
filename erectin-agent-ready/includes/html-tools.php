<?php
/**
 * Pure HTML helpers with no WordPress dependency (unit-tested in tests/).
 */

/**
 * Keep the first <h1> in a document and demote every later <h1> to <h2>.
 * Content of <script>, <style>, <template>, <textarea> and comments is left alone.
 *
 * @param string $html
 * @return string
 */
function ear_demote_extra_h1( $html ) {
	$seen_first_close = false;
	$pattern          = '~<(script|style|template|textarea)\b.*?</\1\s*>|<!--.*?-->|<(/?)h1(\b[^>]*)>~is';

	return preg_replace_callback(
		$pattern,
		static function ( $m ) use ( &$seen_first_close ) {
			if ( ! empty( $m[1] ) || 0 === strpos( $m[0], '<!--' ) ) {
				return $m[0]; // Protected block.
			}
			$closing = '/' === $m[2];
			if ( ! $seen_first_close ) {
				if ( $closing ) {
					$seen_first_close = true;
				}
				return $m[0];
			}
			return $closing ? '</h2>' : '<h2' . $m[3] . '>';
		},
		$html
	);
}

/**
 * Count <h1> opening tags outside scripts/styles/comments.
 *
 * @param string $html
 * @return int
 */
function ear_count_h1( $html ) {
	$clean = preg_replace( '~<(script|style|template|textarea)\b.*?</\1\s*>|<!--.*?-->~is', '', $html );
	return preg_match_all( '~<h1\b~i', $clean );
}

/**
 * Convert an HTML fragment to Markdown. Covers what post content usually
 * contains: headings, paragraphs, links, lists, emphasis, images, quotes,
 * code and simple tables. Unknown elements are unwrapped.
 *
 * @param string $html
 * @param string $base_url Used to absolutise relative links.
 * @return string
 */
function ear_html_to_markdown( $html, $base_url = '' ) {
	if ( '' === trim( (string) $html ) ) {
		return '';
	}
	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div id="ear-root">' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );

	$root = $doc->getElementById( 'ear-root' );
	if ( ! $root ) {
		return trim( strip_tags( $html ) );
	}
	$md = ear_md_children( $root, $base_url, 0 );
	$md = preg_replace( '/(?<=\S) {2,}(?=\S)/', ' ', $md );
	$md = preg_replace( "/[ \t]+\n/", "\n", $md );
	$md = preg_replace( "/\n{3,}/", "\n\n", $md );
	return trim( $md ) . "\n";
}

/** @internal */
function ear_md_children( DOMNode $node, $base, $depth ) {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		$out .= ear_md_node( $child, $base, $depth );
	}
	return $out;
}

/** @internal */
function ear_md_abs( $url, $base ) {
	$url = trim( $url );
	if ( '' === $url || preg_match( '~^([a-z][a-z0-9+.-]*:|#|//)~i', $url ) || '' === $base ) {
		return $url;
	}
	$parts  = parse_url( $base );
	$origin = ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	return '/' === $url[0] ? $origin . $url : rtrim( $base, '/' ) . '/' . $url;
}

/** @internal */
function ear_md_inline( $text ) {
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/** @internal */
function ear_md_node( DOMNode $node, $base, $depth ) {
	if ( XML_TEXT_NODE === $node->nodeType ) {
		return preg_replace( '/\s+/u', ' ', $node->nodeValue );
	}
	if ( XML_ELEMENT_NODE !== $node->nodeType ) {
		return '';
	}
	$tag = strtolower( $node->nodeName );

	switch ( $tag ) {
		case 'script':
		case 'style':
		case 'noscript':
		case 'template':
		case 'form':
		case 'button':
		case 'input':
		case 'select':
		case 'textarea':
		case 'svg':
		case 'iframe':
			return '';

		case 'h1':
		case 'h2':
		case 'h3':
		case 'h4':
		case 'h5':
		case 'h6':
			$text = ear_md_inline( ear_md_children( $node, $base, $depth ) );
			return '' === $text ? '' : "\n\n" . str_repeat( '#', (int) $tag[1] ) . ' ' . $text . "\n\n";

		case 'p':
		case 'div':
		case 'section':
		case 'article':
		case 'header':
		case 'footer':
		case 'main':
		case 'aside':
		case 'figure':
		case 'figcaption':
			$text = trim( ear_md_children( $node, $base, $depth ) );
			return '' === $text ? '' : "\n\n" . $text . "\n\n";

		case 'br':
			return "  \n";

		case 'hr':
			return "\n\n---\n\n";

		case 'strong':
		case 'b':
			$text = ear_md_inline( ear_md_children( $node, $base, $depth ) );
			return '' === $text ? '' : '**' . $text . '**';

		case 'em':
		case 'i':
			$text = ear_md_inline( ear_md_children( $node, $base, $depth ) );
			return '' === $text ? '' : '*' . $text . '*';

		case 'code':
			return '`' . $node->textContent . '`';

		case 'pre':
			return "\n\n```\n" . rtrim( $node->textContent ) . "\n```\n\n";

		case 'a':
			$text = ear_md_inline( ear_md_children( $node, $base, $depth ) );
			$href = $node instanceof DOMElement ? $node->getAttribute( 'href' ) : '';
			if ( '' === $href || 0 === stripos( $href, 'javascript:' ) ) {
				return $text;
			}
			return '' === $text ? '' : '[' . $text . '](' . ear_md_abs( $href, $base ) . ')';

		case 'img':
			$src = $node instanceof DOMElement ? $node->getAttribute( 'src' ) : '';
			$alt = $node instanceof DOMElement ? $node->getAttribute( 'alt' ) : '';
			return '' === $src || 0 === strpos( $src, 'data:' ) ? '' : '![' . ear_md_inline( $alt ) . '](' . ear_md_abs( $src, $base ) . ')';

		case 'blockquote':
			$text = trim( ear_md_children( $node, $base, $depth ) );
			return "\n\n> " . str_replace( "\n", "\n> ", $text ) . "\n\n";

		case 'ul':
		case 'ol':
			$out = "\n";
			$i   = 1;
			foreach ( $node->childNodes as $li ) {
				if ( XML_ELEMENT_NODE !== $li->nodeType || 'li' !== strtolower( $li->nodeName ) ) {
					continue;
				}
				$marker = 'ol' === $tag ? ( $i++ ) . '. ' : '- ';
				$body   = trim( preg_replace( "/\n{2,}/", "\n", ear_md_children( $li, $base, $depth + 1 ) ) );
				$out   .= $marker . str_replace( "\n", "\n  ", $body ) . "\n";
			}
			return 0 === $depth ? "\n" . $out . "\n" : $out;

		case 'table':
			return ear_md_table( $node, $base );

		default:
			return ear_md_children( $node, $base, $depth );
	}
}

/** @internal */
function ear_md_table( DOMNode $table, $base ) {
	$rows = array();
	foreach ( ( new DOMXPath( $table->ownerDocument ) )->query( './/tr', $table ) as $tr ) {
		$cells = array();
		foreach ( $tr->childNodes as $cell ) {
			if ( XML_ELEMENT_NODE === $cell->nodeType && in_array( strtolower( $cell->nodeName ), array( 'td', 'th' ), true ) ) {
				$cells[] = str_replace( '|', '\|', ear_md_inline( ear_md_children( $cell, $base, 1 ) ) );
			}
		}
		if ( $cells ) {
			$rows[] = $cells;
		}
	}
	if ( ! $rows ) {
		return '';
	}
	$cols = max( array_map( 'count', $rows ) );
	$out  = "\n\n";
	foreach ( $rows as $n => $cells ) {
		$cells = array_pad( $cells, $cols, '' );
		$out  .= '| ' . implode( ' | ', $cells ) . " |\n";
		if ( 0 === $n ) {
			$out .= '|' . str_repeat( ' --- |', $cols ) . "\n";
		}
	}
	return $out . "\n";
}

/**
 * Find the likely LCP image (the first <img> in <body> declared at least
 * 300px wide that isn't a logo), load it eagerly with high priority, keep
 * lazy-load plugins (LiteSpeed, WP Rocket, Smush...) away from it, and
 * return a matching <link rel="preload"> for <head>.
 *
 * @param string $html
 * @return array{0:string,1:string} [ html, preload tag or '' ]
 */
function ear_prioritize_lcp_image( $html ) {
	$body = stripos( $html, '<body' );
	if ( false === $body || ! preg_match_all( '~<img\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE, $body ) ) {
		return array( $html, '' );
	}
	foreach ( $m[0] as $match ) {
		list( $tag, $offset ) = $match;
		$attr = static function ( $name ) use ( $tag ) {
			return preg_match( '~\s' . preg_quote( $name, '~' ) . '\s*=\s*(["\'])(.*?)\1~is', $tag, $a ) ? $a[2] : null;
		};
		if ( (int) $attr( 'width' ) < 300 || preg_match( '~logo|icon|avatar|emoji~i', (string) $attr( 'class' ) . ' ' . (string) $attr( 'alt' ) ) ) {
			continue;
		}
		$src    = $attr( 'src' );
		$srcset = $attr( 'srcset' );
		if ( ! $src || 0 === strpos( $src, 'data:' ) ) {
			$src    = $attr( 'data-src' ) ? $attr( 'data-src' ) : $attr( 'data-lazy-src' );
			$srcset = $attr( 'data-srcset' ) ? $attr( 'data-srcset' ) : $attr( 'data-lazy-srcset' );
		}
		if ( ! $src ) {
			return array( $html, '' );
		}

		$new = preg_replace( '~\s(loading|fetchpriority|data-no-lazy|data-skip-lazy)\s*=\s*(["\']).*?\2~i', '', $tag );
		if ( preg_match( '~\sclass\s*=\s*(["\'])~i', $new ) ) {
			$new = preg_replace( '~(\sclass\s*=\s*(["\']))~i', '$1skip-lazy no-lazy ', $new, 1 );
		} else {
			$new = preg_replace( '~^<img\b~i', '<img class="skip-lazy no-lazy"', $new );
		}
		$new  = preg_replace( '~^<img\b~i', '<img loading="eager" fetchpriority="high" data-no-lazy="1" data-skip-lazy="1"', $new );
		$html = substr_replace( $html, $new, $offset, strlen( $tag ) );

		$preload = '<link rel="preload" as="image" fetchpriority="high" href="' . $src . '"';
		if ( $srcset ) {
			$preload .= ' imagesrcset="' . $srcset . '"';
			if ( $sizes = $attr( 'sizes' ) ? $attr( 'sizes' ) : $attr( 'data-sizes' ) ) {
				$preload .= ' imagesizes="' . $sizes . '"';
			}
		}
		return array( $html, $preload . ' />' );
	}
	return array( $html, '' );
}

/**
 * Give the page a <main> landmark and a target for the theme's
 * "Skip to content" link (#content) when the page has neither.
 * Uses the existing #content element, else the Elementor content wrapper.
 *
 * @param string $html
 * @return string
 */
function ear_add_main_landmark( $html ) {
	$clean    = preg_replace( '~<(script|style|template)\b.*?</\1\s*>|<!--.*?-->~is', '', $html );
	$has_main = preg_match( '~<main\b|\srole\s*=\s*["\']main["\']~i', $clean );
	$has_id   = preg_match( '~\sid\s*=\s*["\']content["\']~i', $clean );
	if ( $has_main && $has_id ) {
		return $html;
	}
	if ( $has_id ) {
		return preg_replace( '~(<[a-z0-9]+\b)([^>]*\sid\s*=\s*["\']content["\'])~i', '$1 role="main"$2', $html, 1 );
	}
	// Elementor: the page/post/product body, not the header/footer templates.
	$pattern = '~<(div|section)\b(?=[^>]*\sdata-elementor-type\s*=\s*["\'](?:wp-page|wp-post|single|single-page|single-post|product|archive|product-archive|search-results|error-404)["\'])([^>]*)>~i';
	return preg_replace_callback( $pattern, static function ( $m ) use ( $has_main ) {
		$attrs = $m[2];
		$add   = ' id="content"' . ( $has_main ? '' : ' role="main"' );
		if ( preg_match( '~\sid\s*=~i', $attrs ) ) {
			$add = $has_main ? '' : ' role="main"';
		}
		return '<' . $m[1] . $add . $attrs . '>';
	}, $html, 1 );
}
