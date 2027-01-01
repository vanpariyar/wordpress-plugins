=== WP Post Views – Post Views Counter & Analytics Block ===
Contributors: vanpariyar, ankitatanti, Brijeshdhanani, piyushmultidots, kajalgohel
Tags: post views, views counter, page views, analytics, stats
Requires at least: 5.4
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 1.23.6
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://paypal.me/vanpariyar

Lightweight post views and page views counter for WordPress & custom post types. Display view counts via Gutenberg block, shortcodes, or admin column.

== Description ==

**WP Post Views** is a fast, lightweight **post views counter** and **page view counter** plugin for WordPress. Automatically track visits for **Posts**, **Pages**, and **Custom Post Types** (such as WooCommerce Products or Portfolio items), and display view counts using a native Gutenberg block, shortcodes, or theme templates.

### Features And Options:
* **Post & Page View Counter:** Track views across Posts, Pages, and any registered Custom Post Type.
* **Caching Plugin Compatible:** Counts views via lightweight JavaScript/AJAX (`wppv_counter`) so view tracking keeps working with full-page caching plugins (WP Rocket, W3 Total Cache, LiteSpeed Cache, Cloudflare).
* **Post Views Gutenberg Block:** Insert the **Post Views** block (`wp-post-views/post-views`) anywhere in the Block Editor with typography and spacing controls.
* **Sortable Admin Views Column:** Monitor post and page popularity directly inside the wp-admin list table and sort posts by view count.
* **IP-Based Duplicate View Filtering:** Enable IP filtering in settings to avoid counting repeated refreshes from the same IP address.
* **Shortcodes & Post Meta:** Display individual or aggregate post-type counts with `[WPPV-TOTAL-VIEWS]` and `[WPPV-TOTAL-VIEWS-PER-POST-TYPE]`, or read the `entry_views` post meta in PHP.
* **Performance Optimized:** Uses efficient meta queries and transient caching (`wppv_post_total_views`) for aggregate view counts.

### How to Display Post Views:

**1. Gutenberg Block**
Search for the **Post Views** block in the Block Editor and place it in any post, page, or block theme template.

**2. Shortcodes**
* `[WPPV-TOTAL-VIEWS]` — Display the total view count for the current post.
* `[WPPV-TOTAL-VIEWS-PER-POST-TYPE post_type="post"]` — Display the aggregate view count across all posts in a post type (for example `post`, `page`, or `product`).

**3. PHP Template Tag / Post Meta**
`<?php echo esc_html( get_post_meta( get_the_ID(), 'entry_views', true ) ?: '0' ); ?>`

### Tutorial

[youtube https://youtu.be/11NH5xOBs68]

### Documentation & Development
* User Documentation: [WP Post Views Docs](https://vanpariyar.github.io/wordpress-plugins/wp-post-views/)
* Development happens on GitHub: [WordPress Plugins Monorepo](https://github.com/vanpariyar/wordpress-plugins)
* Create issues or pull requests on GitHub.

== Installation ==

1. Install the plugin via the WordPress.org plugin directory or upload the `wp-post-views` folder to `/wp-content/plugins/`.
2. Activate **WP Post Views** through the **Plugins** menu.
3. Configure post types, IP filtering, and the admin Views column under **Settings → Wp Post Views Settings**.

== Frequently Asked Questions ==

= Does it work with caching plugins? =
Yes. WP Post Views uses a lightweight JavaScript/AJAX request (`wppv_counter`) to count views even when pages are served from full-page cache plugins like WP Rocket, W3 Total Cache, or LiteSpeed Cache.

= Can I track views for custom post types and WooCommerce products? =
Yes. Select any post types (Posts, Pages, Products, or custom post types) on the **Settings → Wp Post Views Settings** screen.

= How can I prevent duplicate views from the same visitor? =
Enable **Views filter on IP** in **Settings → Wp Post Views Settings** so repeated views from the same IP address are not counted multiple times.

= My site is behind a proxy or CDN. How does IP filtering work? =
For security, the plugin only reads `REMOTE_ADDR`. If your server reports the proxy address there, return the visitor address from the header your trusted proxy sets, for example with Cloudflare:

`add_filter( 'wppv_client_ip', function ( $ip ) {
	return isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : $ip;
} );`

Only do this when visitors cannot reach your server directly, otherwise the header can be faked.

= How do I display the view count? =
You have three options:
1. Insert the **Post Views** Gutenberg block.
2. Add the `[WPPV-TOTAL-VIEWS]` or `[WPPV-TOTAL-VIEWS-PER-POST-TYPE]` shortcode.
3. Output `get_post_meta( get_the_ID(), 'entry_views', true )` or `do_shortcode( '[WPPV-TOTAL-VIEWS]' )` in your theme templates.

= Is it lightweight? =
Yes, it's designed with performance in mind. It uses efficient database queries and transient caching for aggregate counts to minimize server load.

== Screenshots ==

1. Post Views column in the WordPress admin Posts list
2. Main plugin settings page showing Views column toggle, IP filtering, and post type checkboxes
3. WooCommerce Products list showing the Views column for custom post types
4. Plugin settings page with IP-based view filtering and custom post types enabled
5. Post Views Gutenberg block rendering view counts inside the block editor
6. Selecting the Post Views block from the Gutenberg block inserter
7. Using the `[WPPV-TOTAL-VIEWS]` shortcode inside the Shortcode block

== Changelog ==
= 1.23.6 - 04/December/2026 =
- Security: Fixed Stored XSS vulnerability via `entry_views` post meta by sanitizing meta on save and escaping/casting output in `[WPPV-TOTAL-VIEWS]` shortcode and Post Views block.

= 1.23.5 - 02/December/2026 =
- Version Bump

= 1.23.4 - 19/September/2026 =
- Fixed PHP test in github Actions
- Added Languages

= 1.23.1 - 20/05/2026 =
- **New Feature:** Added a modern Gutenberg block to display post views.
- **Documentation:** Launched new documentation site using VitePress.
- **Workflow:** Updated GitHub Actions for automated building and WordPress.org asset deployment.
- **Assets:** Added dedicated assets for the WordPress.org plugin page.
- **Testing:** Expanded PHPUnit test suite to include Gutenberg block rendering.

= 1.22.0 - 15/12/2025 =
- Added PHPUnit testing framework, Composer dependencies, and GitHub Actions for CI.

= 1.21.0 - 26/09/2025 =
- Version updates

= 1.18.0 - 16/12/2024 =
- Removed Home page checks from Ajax.
- Now home page views will be counted

= 1.17.0 - 30/11/2024 =
- Complete architecture Changed on How we count views.
- we are using simple Js insted of AJAX.

== Upgrade Notice ==
Please update for the new Gutenberg block and improved performance.
