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
| 8 | 4 `<h1>` elements | Keeps the first `<h1>` on each rendered page and demotes the rest to `<h2>` (scripts and comments untouched) | `includes/headings.php` |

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

# 8 One h1
curl -s https://erectin.info/ | grep -oi '<h1\b' | wc -l
```

## Tests

```bash
php tests/run.php            # headings, HTML→Markdown, Accept negotiation, robots.txt
node tests/webmcp.test.js    # WebMCP registration and execute → MCP endpoint
```

## Turning parts off

```php
add_filter( 'ear_fix_headings', '__return_false' );          // keep the theme's headings
add_filter( 'ear_key_links', fn( $links ) => array_diff_key( $links, [ 'Refunds & Returns' => 1 ] ) );
add_filter( 'ear_product_limit', fn() => 24 );               // products in homepage schema / Markdown
```
