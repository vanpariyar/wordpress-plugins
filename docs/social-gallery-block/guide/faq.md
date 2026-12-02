# Frequently Asked Questions (FAQ)

### Do I need a Facebook, Instagram, or Twitter Developer account?
**No for RSS/Twitter, optional for Instagram.** Twitter Gallery and RSS Gallery work without API keys. Because Instagram increasingly blocks unauthenticated server scraping, Social Gallery Block also supports an optional **Instagram Graph API Access Token** (under **Settings → Social Gallery Block**) and **RSS / JSON Feed URLs** in addition to best-effort public username fetching.

---

### Can I display media from private accounts?
**No.** Social platforms protect private accounts behind login walls. Only connected Graph API accounts or public feeds/profiles can be displayed.

---

### How often does the feed update? (Caching Policy)
Queries are cached in WordPress transients to keep page loads fast and reduce rate-limiting:
- **Instagram Block:** Caches response data for **1 hour** (`HOUR_IN_SECONDS`).
- **Twitter Block:** Caches media tweets for **1 hour** (`HOUR_IN_SECONDS`).
- **RSS Block:** Caches feed items for **12 hours** (using WordPress core's `fetch_feed()` default).

---

### How can I force a cache refresh immediately?
1. Edit the page in Gutenberg and click **Fetch Details** (which sends `refresh=1` to bypass the transient cache), then update the page.
2. Alternatively, clear transients starting with `insta_grid_` or `twitter_grid_`.

---

### Why does the plugin use a server-side image proxy?
Social platforms like Instagram and Twitter protect their CDN image URLs with cross-origin policies (CORP/CORS) and referer checks. The built-in image proxy (`/wp-json/instagram-post-grid/v1/proxy-image`):
- Prevents CORS/CORP blocked images.
- Protects visitor privacy by avoiding direct third-party CDN tracking.
- Enforces an allowlist of supported social CDN domains.

---

### How do I display a Facebook Page?
Use the **RSS Gallery** block:
1. Generate an RSS feed for your public Facebook Page using [RSS.app](https://rss.app/) or a self-hosted [RSS-Bridge](https://github.com/RSS-Bridge/rss-bridge).
2. Paste the feed URL into the **RSS Gallery** block.

---

### Can I use this with Elementor, Divi, or Classic Editor?
**Yes!** Use the `[instagram_post_grid]` shortcode. See the [Shortcode Guide](/social-gallery-block/guide/shortcode) for full details.

---

### How can I customize the gallery styling with CSS?
Target the block wrapper classes in **Appearance → Customize → Additional CSS**:

```css
.wp-block-vanpariyar-instagram-post-grid,
.wp-block-vanpariyar-twitter-post-grid,
.wp-block-vanpariyar-rss-post-grid {
    margin: 2rem 0;
}

.wp-block-vanpariyar-instagram-post-grid .instagram-follower-count {
    font-size: 1rem;
    font-weight: 600;
}

.wp-block-vanpariyar-instagram-post-grid .blocks-gallery-item img {
    border-radius: 8px;
}
```

---

### What if Instagram shows "Instagram now requires login" or "blocked or rate-limited"?
Instagram blocks unauthenticated scraping from many server IPs. To resolve this reliably:
1. Go to **Settings → Social Gallery Block**, enter your Instagram Graph API access token, and set **Data Source** to **Instagram Graph API** in the block sidebar.
2. Or set **Data Source** to **RSS / JSON Feed URL** and paste an RSS-Bridge / JSON Feed URL for the public profile.
