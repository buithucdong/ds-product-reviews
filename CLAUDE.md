# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

DS Product Reviews is a WordPress plugin by [D-Solutions](https://d-solutions.vn) providing a custom product review system with image uploads, live preview settings, and auto-replacement of WooCommerce default reviews. UI language is Vietnamese. Compatible with WooCommerce, Bricks Builder, Elementor, Flatsome, and any WooCommerce theme.

## Architecture

```
ds-product-reviews.php          # Bootstrap: constants, requires, singleton, WooCommerce tab replacement, migration
includes/
  class-ds-ajax.php             # DS_Reviews_Ajax — AJAX handlers (get_reviews, submit_review + image upload)
  class-ds-admin.php            # DS_Reviews_Admin — Settings page (colors with live preview, image limits, toggles)
  class-ds-shortcode.php        # DS_Reviews_Shortcode — [ds_product_reviews] shortcode
assets/
  css/ds-reviews.css            # Frontend styles with CSS variables
  css/ds-admin.css              # Admin two-column layout + preview panel styles
  js/ds-reviews.js              # Frontend JS (AJAX, rating input, image preview/upload, lightbox)
uninstall.php                   # Cleanup on plugin deletion (removes options and transients)
readme.txt                      # WordPress.org-style readme with changelog
```

**Data storage (Hybrid):** Reviews stored as WordPress comments (`comment_type = 'review'`) in `wp_comments`. Metadata in `wp_commentmeta`: `rating` (float), `verified` (0/1), `ds_review_images` (array of attachment IDs). Fully compatible with WooCommerce admin.

**Settings:** `wp_options` key `ds_reviews_settings` (single array). Fields: 8 colors, max_images, max_image_size, auto_approve, rate_limit, woo_replace. Colors output as CSS variables scoped to `#ds-reviews` via `wp_add_inline_style`.

**WooCommerce integration:**
- Auto-replaces the Reviews tab via `woocommerce_product_tabs` filter (priority 98)
- Buyer verification via `wc_customer_bought_product()`
- Settings page under WooCommerce menu (falls back to Settings menu without WooCommerce)
- "Cài đặt" link on the Plugins page

**AJAX endpoints:**
- `ds_submit_review` — submit review with optional image upload (7-layer security), configurable rate limiting
- `ds_get_reviews` — fetch reviews with filtering (latest, top-rated, buyers-only) and stats

**Image upload security:** nonce, file count limit, file size limit, extension validation (jpg/jpeg/png/webp), MIME verification via `getimagesize()`, `sanitize_file_name()`, `wp_handle_upload()`.

**Admin settings page:** Two-column layout — color pickers on the left, live preview panel (sticky) on the right showing mock review data. Color changes update preview instantly via wpColorPicker callbacks setting CSS variables on `#ds-reviews`.

## Development

No build step, no package manager. To develop:

1. Copy/symlink plugin directory into `wp-content/plugins/`
2. Activate from WP Admin
3. Configure at WooCommerce → DS Reviews (or Settings → DS Reviews)
4. Reviews auto-appear on WooCommerce product pages, or use `[ds_product_reviews]` shortcode

**Legacy migration:** On first activation, reviews from old `_ds_product_reviews` post_meta are migrated to wp_comments (tracked by `ds_reviews_migrated` option).

**Uninstall:** `uninstall.php` removes `ds_reviews_settings`, `ds_reviews_migrated` options and `ds_reviews_activated` transient.
