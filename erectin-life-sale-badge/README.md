# erectin.life: Arabic sale badge

Shows «تخفيض» instead of "SALE" on the product sale badge of erectin.life (Wavio theme).

The theme draws "SALE" as SVG shapes in `wavio/template-parts/woocommerce-sale-icon.php`, so translation plugins
cannot change it. This must-use plugin swaps WooCommerce's two sale-flash templates (product lists and product page)
for the same badge with the Arabic word, and is not affected by theme updates.

**Install:** copy `erectin-arabic-sale-badge.php` and the `erectin-arabic-sale-badge/` folder to
`wp-content/mu-plugins/`, then purge the LiteSpeed cache.

**Undo:** delete both, then purge the cache.
