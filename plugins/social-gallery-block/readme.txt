=== Social Gallery Block – Instagram, Twitter & RSS Feed Gallery ===
Contributors: vanpariyar
Tags: instagram, social feed, twitter, rss, gallery
Requires at least: 5.0
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 2.2.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Display Instagram feeds (Graph API or RSS/JSON), Twitter (X) media, and RSS photo galleries in responsive Gutenberg blocks or shortcodes.

== Description ==

**Social Gallery Block** is a lightweight WordPress **social media feed and photo gallery** plugin. Showcase your **Instagram feed**, **Twitter (X) media feed**, and **RSS / Facebook Page feed** in responsive grid layouts using native Gutenberg blocks or the `[instagram_post_grid]` shortcode.

### Key Features:
* **3 Dedicated Social Feed Blocks:** Includes **Social Gallery Block** (Instagram), **Twitter Gallery** (X media grid), and **RSS Gallery** (any RSS 2.0 / Atom feed, ideal for Facebook Pages via RSS bridges).
* **Flexible Instagram Sources:** Connect an official **Instagram Graph API** access token under **Settings → Social Gallery Block**, load posts from any **RSS / JSON Feed URL** (such as RSS-Bridge or JSON Feed), or fetch public usernames.
* **Twitter (X) & RSS Without Paid APIs:** Embed public X/Twitter photo grids and RSS media feeds without paid developer API subscriptions.
* **Shortcode & Page Builder Ready:** Use `[instagram_post_grid]` (`source`, `username`, `feed_url`, `columns`, `count`, `cropped`, `showFollowers`) in Elementor, Divi, WPBakery, Classic Editor, widgets, or theme templates.
* **1-Hour Transient Caching:** Caches social feed responses in WordPress transients to keep page loads fast and avoid rate limits, with instant manual refresh via **Fetch Details**.
* **Privacy-Friendly Image Proxy:** Routes Instagram, Facebook, and Twitter CDN media through a built-in REST proxy to prevent CORS/CORP broken images and block third-party visitor tracking.
* **Responsive Grid Controls:** Customize columns (1–8 for Instagram, 1–6 for Twitter/RSS), post count (1–12), square 1:1 image cropping, and follower count badge.

### Documentation & Support

User documentation and guides:
https://vanpariyar.github.io/wordpress-plugins/social-gallery-block/

Source code and issue tracker:
https://github.com/vanpariyar/wordpress-plugins

== Frequently Asked Questions ==

= How do I display an Instagram feed reliably? =

Go to **Settings → Social Gallery Block** to add an **Instagram Graph API** access token for your connected account, or set the block **Data Source** to **RSS / JSON Feed URL** to use a public RSS-Bridge or JSON Feed URL.

= Can I use Social Gallery Block with Elementor, Divi, or Classic Editor? =

Yes. Insert the `[instagram_post_grid]` shortcode anywhere (for example `[instagram_post_grid source="graph_api" columns="4" count="8"]` or `[instagram_post_grid source="feed" feed_url="https://example.com/feed.json"]`).

= How do I display a Facebook Page feed? =

Use the **RSS Gallery** block with an RSS feed URL generated from your public Facebook Page using an RSS bridge such as RSS-Bridge or RSS.app.

= How often does the gallery cache update? =

Instagram and Twitter feeds are cached for 1 hour using WordPress transients, and RSS feeds use WordPress core's 12-hour `fetch_feed()` cache. Click **Fetch Details** in the Gutenberg editor to bypass cache immediately.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/social-gallery-block/` or install from the WordPress plugin directory.
2. Activate the plugin through the **Plugins** screen.
3. Optional (for Instagram Graph API): go to **Settings → Social Gallery Block** and save your Instagram Graph API access token.
4. Edit any post or page, insert **Social Gallery Block**, **Twitter Gallery**, or **RSS Gallery**, choose your source, and publish.

== Screenshots ==

1. Social Gallery Block in the Gutenberg editor showing the Data Source selector and live grid preview
2. Settings → Social Gallery Block screen for configuring an Instagram Graph API Access Token
3. Responsive gallery grid rendered on the frontend
4. RSS Gallery block rendering a live feed grid inside the Gutenberg editor

== Changelog ==
= 2.2.1 =
* Version Update

= 2.2.0 =
* NEW: Added Twitter Gallery block (No API key required).
* NEW: Added RSS Gallery block (Support for Facebook pages via RSS bridges).
* NEW: Refactored Instagram block to be Dynamic (PHP-rendered).
* IMPROVED: Unified design system and shared styles for all social grids.
* IMPROVED: Expanded image proxy to support Twitter and Facebook media domains.

= 2.1.0 =
* NEW: Added `[instagram_post_grid]` shortcode support.
* NEW: Images now link to original Instagram posts.
* NEW: Added 1-hour server-side caching for better performance.
* IMPROVED: Refined API headers to prevent 401/429 errors.
* IMPROVED: Better error reporting in the Gutenberg editor.
* FIX: Resolved image proxying and loading issues.
* CHORE: Updated metadata and documentation for WordPress.org submission.

= 2.1 =
- Fix the plugin name and working on gallery not showing
= 2.0 =
- Fix the gallery is not rendering after Update
= 1.8 =
- Minor Changes (Typo and Name Fix)
= 1.0 =
- Initial: First Version

== Upgrade Notice ==
Please update to 2.1.0 for significantly improved performance, clickable images, and shortcode support.
