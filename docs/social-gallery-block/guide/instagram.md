# Instagram Gallery

The **Instagram Gallery** block embeds a responsive grid of recent Instagram posts into your WordPress posts and pages.

---

## ✨ Features

- **Multiple Data Sources:** Supports the official **Instagram Graph API** (via **Settings → Social Gallery Block**), any **RSS or JSON Feed URL** (e.g. RSS-Bridge or JSON Feed), and best-effort **Public Username** fetching.
- **Editor Previews:** Edit settings in Gutenberg with a live visual preview.
- **Follower Count:** Optional display of the account's total follower count formatted compactly (e.g., `12.5K`, `1.8M`).
- **Responsive Grid:** Select anywhere from 1 to 8 columns with built-in responsive styling on tablets and mobile devices.
- **Image Cropping:** Toggle between 1:1 square cropped thumbnails and natural photo dimensions.
- **High Performance:** Queries are cached locally for 1 hour using WordPress transients, with manual cache bypass when clicking **Fetch Details**.
- **Privacy & CORS-Safe:** Instagram/Facebook CDN images are served through a server-side proxy (`/wp-json/instagram-post-grid/v1/proxy-image`) to prevent cross-origin media blocks.
- **Shortcode Included:** Can also be embedded anywhere using `[instagram_post_grid]`.

---

## 🛠️ How to Use in Gutenberg

1. In the Block Editor, click **+** and search for **"Social Gallery"** or **"Instagram"**.
2. Select the **Social Gallery Block**.
3. Choose your **Data Source** in the block sidebar or placeholder:
   - **Instagram Graph API (Settings Token):** Add your Instagram Graph API user access token under **Settings → Social Gallery Block**, then click **Fetch Details**.
   - **RSS / JSON Feed URL:** Paste any RSS/Atom or JSON Feed URL (such as an RSS-Bridge feed) and click **Fetch Details**.
   - **Public Username (Best Effort):** Enter an Instagram handle (e.g., `nasa` or `@nasa`) and click **Fetch Details**. *(Note: Instagram frequently blocks unauthenticated server scraping behind a login wall; use Graph API or an RSS/JSON feed if blocked.)*
4. Customize display controls:
   - **Show follower count:** Toggles the follower count banner above the grid.
   - **Crop images?:** Crops all photos to square 1:1 aspect ratio.
   - **Column Settings:** Choose from 1 to 8 columns.
   - **Post Count:** Choose how many posts to display (up to 12).
5. Publish or update your page.

![Instagram Gallery in Block Editor](/social-gallery-block/screenshot-1.png)
*Social Gallery Block in Gutenberg with Data Source selector (`Instagram Graph API`, `RSS / JSON Feed URL`, or `Public Username`).*

### Graph API Token Settings

If you choose **Instagram Graph API**, enter your access token under **Settings → Social Gallery Block**:

![Social Gallery Block Settings Page](/social-gallery-block/screenshot-2.png)
*WordPress admin settings page for configuring your Instagram Graph API Access Token.*

### Frontend Gallery

![Instagram Gallery Frontend](/social-gallery-block/screenshot-3.png)
*Live Instagram gallery grid rendered on a WordPress post.*

---

## ⚙️ Block Settings Reference

| Setting | Type | Range / Options | Description | Default |
| :--- | :--- | :--- | :--- | :--- |
| **Data Source** | Select | `graph_api`, `feed`, `username` | Choose where Instagram media is fetched from. | `username` |
| **Instagram Username** | Text | Public username | Account handle (used when Data Source is `username`). | `""` |
| **RSS or JSON Feed URL** | URL | Valid HTTP/HTTPS feed URL | Feed URL (used when Data Source is `feed`). | `""` |
| **Show follower count** | Toggle | On / Off | Displays formatted follower count above grid when available. | `Off` |
| **Crop images?** | Toggle | On / Off | Crops gallery thumbnails to square 1:1 aspect ratio. | `On` |
| **Column Settings** | Slider | 1 – 8 columns | Number of columns in desktop view. | `4` |
| **Post Count** | Slider | 1 – 12 posts | Number of recent posts to show. | `12` |

---

## 🏷️ Shortcode Usage

You can also display the Instagram grid in the Classic Editor, page builders, or theme templates using the `[instagram_post_grid]` shortcode:

```text
[instagram_post_grid source="graph_api" columns="4" count="12" cropped="yes" showFollowers="true"]
```

Or with an RSS/JSON feed:

```text
[instagram_post_grid source="feed" feed_url="https://example.com/instagram-feed.json" columns="3" count="6"]
```

See the [Shortcode Guide](/social-gallery-block/guide/shortcode) for all attributes.

---

## 🔍 Troubleshooting

### Instagram Requires Login / Blocked Server Request
Instagram aggressively blocks unauthenticated server scraping and may return a login shell (`PolarisLoggedOut`) or HTTP `401`/`403`/`429` even for active public accounts. When that happens:
1. For your own account, add an Instagram Graph API access token under **Settings → Social Gallery Block** and switch **Data Source** to **Instagram Graph API**.
2. For third-party public feeds, switch **Data Source** to **RSS / JSON Feed URL** and provide a valid RSS or JSON feed URL.

### Transient Cache & Image Proxying
Results are cached for **1 hour** (`HOUR_IN_SECONDS`). Clicking **Fetch Details** in the editor forces a fresh fetch (`refresh=1`). Social CDN URLs (`cdninstagram.com`, `fbcdn.net`) are routed through `/wp-json/instagram-post-grid/v1/proxy-image` to prevent CORS/CORP image blocking.
