# Erectin Agent Ready (WordPress plugin)

Fixes the eight agent-readiness findings for erectin.info (WordPress + WooCommerce).

| # | Finding | What the plugin does | File |
|---|---------|----------------------|------|
| 1 | No WebMCP tools | Registers `search_products`, `get_product` and `get_store_info` with `navigator.modelContext.registerTool()` on page load; adds `toolname`/`tooldescription` to the product search form | `includes/webmcp.php`, `assets/webmcp.js` |
| 2 | No MCP Server Card | Serves `/.well-known/mcp/server-card.json` for a real, read-only MCP server at `/wp-json/erectin/v1/mcp` (Streamable HTTP, JSON-RPC) with the same three tools | `includes/mcp.php` |
| 3 | Prices need JavaScript | Server-rendered `ItemList` of `Product` + `Offer` (price, priceCurrency, availability) on the homepage, plus a "Prices" link to the shop page in the footer | `includes/schema.php`, `includes/links.php` |
| 4 | No About link | Footer "Site information" nav linking About, Prices, Contact, Privacy, Terms, Refunds (whichever pages exist). Creates a **draft** About page on activation if none exists | `includes/links.php` |
| 5 | No Content-Signal | Adds `Content-Signal: search=yes, ai-input=yes, ai-train=no` to the `User-agent: *` group of robots.txt | `includes/robots.php` |
| 6 | No sameAs | `Organization` JSON-LD with `sameAs` from your config; also merged into Yoast / Rank Math's Organization node | `includes/schema.php` |
| 7 | No Markdown | `Accept: text/markdown` (or `?format=markdown`) returns `text/markdown` for the homepage, pages, posts, products and shop/category pages. HTML gets `Vary: Accept` and a `<link rel="alternate" type="text/markdown">` | `includes/markdown.php` |
| + | Official brand signals | `Brand` node (Erectin / إيريكتين) and `brand` + `manufacturer` on every Product — ours, Rank Math's and WooCommerce's — pointing at this site; Organization gets `alternateName` and an Arabic description | `includes/brand.php`, `includes/schema.php` |
| + | AI engines | `/llms.txt` in Arabic: states this is the official Erectin site, lists products with prices, key pages and official profiles | `includes/llms.php` |
| + | Image alt text, lighter pages | Empty `alt` on product and attachment images is filled from the product name or image title (camera file names skipped); WordPress emoji script removed | `includes/seo-extras.php` |
| + | PageSpeed (LCP, landmarks) | The first large non-logo image loads eagerly with `fetchpriority="high"` and a `<link rel="preload">`, and is excluded from LiteSpeed / other lazy-loaders (`data-no-lazy`, `skip-lazy`). Pages without a `<main>` get `role="main"` and an `id="content"` target for the skip link | `includes/performance.php` |
| + | Site icon (favicon) | The Erectin "E" icon on every page, the login screen and admin: SVG + ICO + 48/96/192 PNG, apple-touch-icon, `/site.webmanifest` (with a maskable icon) and `/favicon.ico`. Replaces the Customizer site icon and is used as the schema logo and MCP card icon. Google shows it next to search results after recrawling the homepage | `includes/favicon.php`, `assets/icons/` |
| 8 | 4 `<h1>` elements | Keeps the first `<h1>` on each rendered page and demotes the rest to `<h2>` (scripts and comments untouched) | `includes/headings.php` |

## Rank Math

The plugin works alongside Rank Math and does not repeat it: titles, meta descriptions, Open Graph and the XML sitemap stay with Rank Math, and the plugin adds its brand and `sameAs` data into Rank Math's schema instead of printing a second Organization. In Rank Math:

- **Titles & Meta → Local SEO**: set *Person or Company* to **Organization**, name **Erectin**, and upload the logo.
- **Titles & Meta → Social Meta**: fill in the official social profiles.
- **Instant Indexing**: enable it (IndexNow) so Bing and other engines pick up changes quickly.
- **General Settings → Others / Webmaster Tools**: verify the site in Google Search Console and Bing Webmaster Tools and submit `sitemap_index.xml`.

## Install

1. Copy the `erectin-agent-ready` folder to `wp-content/plugins/` (or zip it and use **Plugins → Add New → Upload**).
2. Activate **Erectin Agent Ready**.
3. Go to **Settings → Permalinks** and click **Save** once (refreshes rewrite rules for the REST endpoint).
4. Do the three manual steps below.
5. Purge any page cache / CDN cache.

## Manual steps (the plugin can't do these for you)

**a. Publish the About page (finding 4).** Activation created a draft page "About Us" (`/about/`) only if no about page existed. Write real content and publish it; the footer link appears once it is published.

**b. Add your real profile URLs (finding 6).** In `wp-config.php`:

```php
define( 'EAR_SAME_AS', 'https://www.facebook.com/YOUR_PAGE,https://www.instagram.com/YOUR_HANDLE,https://www.trustpilot.com/review/erectin.info' );
define( 'EAR_CONTACT_EMAIL', 'support@erectin.info' ); // optional
```

Only list profiles that are really yours; `sameAs` is omitted while this is empty.

Brand text can be changed too (defaults shown):

```php
define( 'EAR_BRAND_NAME', 'Erectin' );
define( 'EAR_BRAND_ALT_NAMES', 'إيريكتين,ايريكتين,Erectin Official,إيريكتين الموقع الرسمي' );
define( 'EAR_BRAND_DESCRIPTION', 'الموقع الرسمي لعلامة Erectin (إيريكتين): كبسولات مكمّل غذائي للرجال. اطلب المنتج الأصلي مباشرة من المصدر.' );
```

**c. Check robots.txt (finding 5).** WordPress only generates robots.txt when there is **no physical `robots.txt` file** in the web root. If one exists (common with SEO plugins that write a file, or a hand-made file), add this under `User-agent: *` yourself:

```
Content-Signal: search=yes, ai-input=yes, ai-train=no
```

Change the policy with `define( 'EAR_CONTENT_SIGNAL', 'search=yes, ai-input=no, ai-train=no' );`.

## Hosting notes

- **`/.well-known/` on Nginx.** Some hosts serve `/.well-known/` straight from disk, so the request never reaches WordPress and returns 404. If `server-card.json` 404s after activation, either route it to WordPress:

  ```nginx
  location ^~ /.well-known/mcp/ { try_files $uri /index.php?$args; }
  ```

  or write it as a static file from the plugin's output:

  ```bash
  mkdir -p .well-known/mcp
  wp eval 'echo wp_json_encode( ear_server_card(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );' > .well-known/mcp/server-card.json
  ```
- **Page caches / CDN (WP Rocket, LiteSpeed, Cloudflare).** Markdown negotiation depends on the `Accept` header. The plugin sends `Vary: Accept`, but some caches ignore `Vary`. If `Accept: text/markdown` returns cached HTML, exclude requests with that header from the cache (or rely on `?format=markdown`, which caches separately).
- **Security / bot plugins.** Finding 1 said the scanner's render of the homepage "returned an error". That is usually a firewall, bot challenge (e.g. Cloudflare "Under attack" / Bot Fight mode) or a fatal JS error. If the scanner still can't render the page after installing, allow-list it in the firewall or check the browser console for errors.

## Verify

```bash
# 1 WebMCP: registration script is in the HTML
curl -s https://erectin.info/ | grep -c 'navigator.modelContext\|EAR_WEBMCP'

# 2 Server card + MCP endpoint
curl -si https://erectin.info/.well-known/mcp/server-card.json | head -1
curl -s https://erectin.info/wp-json/erectin/v1/mcp -H 'Content-Type: application/json' \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"search_products","arguments":{"limit":3}}}'

# 3 Offer schema with prices on the homepage
curl -s https://erectin.info/ | grep -o '"priceCurrency":"[A-Z]*"' | head -3

# 4 About link
curl -s https://erectin.info/ | grep -o 'href="[^"]*about[^"]*"' | head -1

# 5 Content signal
curl -s https://erectin.info/robots.txt | grep Content-Signal

# 6 sameAs
curl -s https://erectin.info/ | grep -o '"sameAs":\[[^]]*\]'

# 7 Markdown
curl -si -H 'Accept: text/markdown' https://erectin.info/ | grep -i '^content-type'

# Brand + llms.txt
curl -s https://erectin.info/llms.txt | head -5
curl -s https://erectin.info/ | grep -o '"@type":"Brand"' | head -1

# 8 One h1
curl -s https://erectin.info/ | grep -oi '<h1\b' | wc -l
```

## Tests

```bash
php tests/run.php            # headings, HTML→Markdown, Accept negotiation, robots.txt
php tests/brand.php          # Brand node, Rank Math / WooCommerce schema enrichment
node tests/webmcp.test.js    # WebMCP registration and execute → MCP endpoint
```

## Turning parts off

```php
add_filter( 'ear_fix_headings', '__return_false' );          // keep the theme's headings
add_filter( 'ear_key_links', fn( $links ) => array_diff_key( $links, [ 'Refunds & Returns' => 1 ] ) );
add_filter( 'ear_product_limit', fn() => 24 );               // products in homepage schema / Markdown
```
- **Favicon file in the web root.** If the server has its own `favicon.ico` next to `wp-config.php`, it is served instead of the plugin's. Replace it with `wp-content/plugins/erectin-agent-ready/assets/icons/favicon.ico` (or delete it). After that, request a recrawl of the homepage in Google Search Console (URL inspection → Request indexing); the icon in results updates within days to a few weeks.
