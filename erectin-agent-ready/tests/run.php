<?php
/**
 * Unit tests for the WordPress-independent parts. Run: php tests/run.php
 */
define( 'ABSPATH', __DIR__ );
$filters = array();
function add_filter( $h, $cb, $p = 10, $a = 1 ) { global $filters; $filters[ $h ] = $cb; }
function add_action( ...$a ) {}
function apply_filters( $h, $v ) { return $v; }
function wp_unslash( $v ) { return $v; }
function sanitize_key( $v ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', $v ) ); }
function ear_content_signal() { return 'search=yes, ai-input=yes, ai-train=no'; }

require dirname( __DIR__ ) . '/includes/html-tools.php';
require dirname( __DIR__ ) . '/includes/markdown.php';
require dirname( __DIR__ ) . '/includes/robots.php';

$fail = 0;
function check( $name, $cond ) { global $fail; echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n"; if ( ! $cond ) { $fail++; } }

// Headings.
$page = '<header><h1 class="site-title"><a href="/">Erectin</a></h1></header><script>var s="<h1>x</h1>";</script>'
	. '<!-- <h1>c</h1> --><main><h1 class="hero">Natural Male Enhancement</h1><h1>Why choose us</h1><H1 id=x>FAQ</H1></main>';
$out = ear_demote_extra_h1( $page );
check( 'four h1 counted (scripts/comments ignored)', 4 === ear_count_h1( $page ) );
check( 'one h1 left', 1 === ear_count_h1( $out ) );
check( 'first h1 kept', false !== strpos( $out, '<h1 class="site-title">' ) );
check( 'later h1 demoted with attributes', false !== strpos( $out, '<h2 class="hero">Natural Male Enhancement</h2>' ) && false !== strpos( $out, '<h2 id=x>FAQ</h2>' ) );
check( 'script untouched', false !== strpos( $out, 'var s="<h1>x</h1>"' ) );
check( 'comment untouched', false !== strpos( $out, '<!-- <h1>c</h1> -->' ) );
check( 'single h1 page unchanged', '<h1>A</h1><p>b</p>' === ear_demote_extra_h1( '<h1>A</h1><p>b</p>' ) );

// Markdown conversion.
$md = ear_html_to_markdown( '<h2>Benefits</h2><p>Made with <strong>natural</strong> <a href="/shop/">ingredients</a>.</p><ul><li>One</li><li>Two<ul><li>Nested</li></ul></li></ul><script>x()</script><table><tr><th>Pack</th><th>Price</th></tr><tr><td>1 month</td><td>$59.95</td></tr></table>', 'https://erectin.info/' );
check( 'md heading', false !== strpos( $md, '## Benefits' ) );
check( 'md bold + absolute link', false !== strpos( $md, '**natural** [ingredients](https://erectin.info/shop/)' ) );
check( 'md nested list', false !== strpos( $md, "- One\n- Two\n  - Nested" ) );
check( 'md drops script', false === strpos( $md, 'x()' ) );
check( 'md table', false !== strpos( $md, "| Pack | Price |\n| --- | --- |\n| 1 month | $59.95 |" ) );
check( 'md utf8', false !== strpos( ear_html_to_markdown( '<p>Café – ✓</p>' ), 'Café – ✓' ) );

// Accept negotiation.
check( 'accept text/markdown', ear_wants_markdown( 'text/markdown' ) );
check( 'accept markdown preferred', ear_wants_markdown( 'text/markdown, text/html;q=0.5' ) );
check( 'browser accept -> html', ! ear_wants_markdown( 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8' ) );
check( 'html preferred -> html', ! ear_wants_markdown( 'text/html, text/markdown;q=0.5' ) );
check( 'empty -> html', ! ear_wants_markdown( '' ) );

// robots.txt.
$robots = $filters['robots_txt']( "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: https://erectin.info/wp-sitemap.xml\n" );
check( 'robots has Content-Signal in * group', (bool) preg_match( "/User-agent: \*\n(#.*\n)*Content-Signal: search=yes, ai-input=yes, ai-train=no\nDisallow: \/wp-admin\//", $robots ) );
check( 'robots keeps sitemap', false !== strpos( $robots, 'Sitemap: https://erectin.info/wp-sitemap.xml' ) );
check( 'robots idempotent', $robots === $filters['robots_txt']( $robots ) );
check( 'robots with no group', 0 === strpos( $filters['robots_txt']( '' ), "User-agent: *\n#" ) );

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );
