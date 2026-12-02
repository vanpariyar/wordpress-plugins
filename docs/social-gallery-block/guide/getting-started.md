# Getting Started

**Social Gallery Block** is a lightweight, high-performance WordPress plugin that embeds media feeds into responsive, customizable grid layouts.

It includes dedicated blocks for:
- **Instagram Gallery:** Display recent media via an Instagram Graph API access token, an RSS/JSON feed URL, or a public Instagram handle.
- **Twitter (X) Gallery:** Showcase media tweets from any public X (Twitter) handle without a paid developer API.
- **RSS Gallery (Facebook):** Render media items from any RSS feed, perfect for displaying Facebook Page updates via RSS bridges.

---

## Requirements

- **WordPress:** 6.0 or higher
- **PHP:** 7.4 or higher
- **Browsers:** Modern Evergreen browsers (Chrome, Firefox, Safari, Edge)

---

## Installation

### Method 1: WordPress Plugin Directory (Recommended)
1. Go to your WordPress Dashboard → **Plugins** → **Add New Plugin**.
2. Search for **"Social Gallery Block"**.
3. Click **Install Now**, then click **Activate**.

### Method 2: Manual ZIP Upload
1. Download the latest `.zip` release from [WordPress.org](https://wordpress.org/plugins/social-gallery-block/) or [GitHub Releases](https://github.com/vanpariyar/wordpress-plugins/releases).
2. In your WordPress admin, go to **Plugins** → **Add New Plugin** → **Upload Plugin**.
3. Choose the `.zip` file and click **Install Now**.
4. Activate the plugin upon installation.

### Method 3: Via WP-CLI
```bash
wp plugin install social-gallery-block --activate
```

---

## Quick Usage

### In the Block Editor (Gutenberg)
1. Open any page or post in the WordPress Block Editor.
2. Click the **+** (Add block) button.
3. Search for:
   - **"Instagram"** → *Social Gallery Block*
   - **"Twitter"** → *Twitter Gallery*
   - **"RSS"** → *RSS Gallery*
   *(or simply search **"Social Gallery"** to view all three blocks)*.
4. Choose your data source (Graph API token, RSS/JSON Feed URL, or username) in the block inspector sidebar.
5. Customize columns, count, and appearance settings in the right sidebar.

![Social Gallery Block in Gutenberg Editor](/social-gallery-block/screenshot-1.png)
*Social Gallery Block inside the Gutenberg block editor with Data Source controls and live grid preview.*

### Frontend Output

![Social Gallery Block Frontend Display](/social-gallery-block/screenshot-3.png)
*Responsive gallery grid rendered on the frontend.*

### Via Shortcode
For page builders (Elementor, Divi, Beaver Builder), widgets, or Classic Editor:

```text
[instagram_post_grid source="graph_api" columns="4" count="12" cropped="yes" showFollowers="true"]
```

See the [Shortcode Guide](/social-gallery-block/guide/shortcode) for full parameter details.

---

## Local Development

If you wish to contribute to or customize the plugin inside the monorepo:

```bash
cd plugins/social-gallery-block
npm install
npm run build
```

- `npm run build`: Compiles production assets for all blocks into `build/`.
- `npm start`: Starts webpack development mode with file watching.
- `npm run format`: Automatically formats JavaScript files using `@wordpress/scripts`.
