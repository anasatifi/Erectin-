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

// LCP image.
$page = '<html><head><title>x</title></head><body><a class="skip-link screen-reader-text" href="#content">Skip</a>'
	. '<img src="/logo.png" width="400" height="80" class="custom-logo" alt="Erectin">'
	. '<img src="https://erectin.info/i/small.webp" width="120" height="120" alt="">'
	. '<img loading="lazy" decoding="async" width="1200" height="1200" src="https://erectin.info/wp-content/uploads/2026/09/hero.webp" class="attachment-full size-full wp-image-7156" alt="ايريكتين erectin" srcset="https://erectin.info/wp-content/uploads/2026/09/hero.webp 1200w, https://erectin.info/wp-content/uploads/2026/09/hero-300x300.webp 300w" sizes="(max-width: 1200px) 100vw, 1200px">'
	. '<img loading="lazy" width="800" src="/second.webp" alt="b"></body></html>';
list( $out, $preload ) = ear_prioritize_lcp_image( $page );
check( 'lcp: hero gets eager + high priority', (bool) preg_match( '~<img loading="eager" fetchpriority="high" data-no-lazy="1" data-skip-lazy="1"[^>]*class="skip-lazy no-lazy attachment-full[^>]*wp-image-7156~', $out ) );
check( 'lcp: lazy removed from hero only', 1 === substr_count( $out, 'loading="lazy"' ) && false !== strpos( $out, 'loading="lazy" width="800"' ) );
check( 'lcp: logo and small image untouched', false !== strpos( $out, '<img src="/logo.png" width="400" height="80" class="custom-logo" alt="Erectin">' ) && false !== strpos( $out, '<img src="https://erectin.info/i/small.webp" width="120"' ) );
check( 'lcp: preload tag', 0 === strpos( $preload, '<link rel="preload" as="image" fetchpriority="high" href="https://erectin.info/wp-content/uploads/2026/09/hero.webp" imagesrcset="' ) && false !== strpos( $preload, 'imagesizes="(max-width: 1200px) 100vw, 1200px"' ) );
list( , $p2 ) = ear_prioritize_lcp_image( '<body><img src="data:image/gif;base64,R0" data-src="/real.webp" width="900"></body>' );
check( 'lcp: uses data-src when already lazy', false !== strpos( $p2, 'href="/real.webp"' ) );
check( 'lcp: no candidate -> unchanged', array( '<body><img src="/a.png" width="50"></body>', '' ) === ear_prioritize_lcp_image( '<body><img src="/a.png" width="50"></body>' ) );

// Landmarks.
$el = '<body><a href="#content">Skip</a><div data-elementor-type="header" class="h">H</div><div data-elementor-type="wp-page" data-elementor-id="12" class="elementor elementor-12">Body</div></body>';
$lm = ear_add_main_landmark( $el );
check( 'landmark: elementor page body gets id + role', false !== strpos( $lm, '<div id="content" role="main" data-elementor-type="wp-page"' ) );
check( 'landmark: header untouched', false !== strpos( $lm, '<div data-elementor-type="header" class="h">' ) );
check( 'landmark: existing #content gets role', false !== strpos( ear_add_main_landmark( '<body><div class="x" id="content">c</div></body>' ), '<div role="main" class="x" id="content">' ) );
$ok = '<body><main id="content">c</main></body>';
check( 'landmark: already fine -> unchanged', $ok === ear_add_main_landmark( $ok ) );

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );
