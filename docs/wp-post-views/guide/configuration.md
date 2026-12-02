# Configuration

The WP Post Views settings allow you to control which content is tracked and how the counting logic behaves. You can access these settings by navigating to **Settings > Wp Post Views Settings** in your WordPress dashboard.

## Settings Overview

![Settings Page](/wp-post-views/screenshot-2.png)

### Count Views For
Select the post types you want to track. By default, **Posts** and **Pages** are selected. If you have custom post types (like Products or Portfolio), they will appear here as well.

### Views Filter on IP
If you want to prevent multiple views from the same IP address from skewing your view counts, enable IP-based view filtering in the settings screen.

![IP Filtering Enabled](/wp-post-views/screenshot-4.png)
*Plugin settings with Views filter on IP and custom post types enabled.*

### Views Admin Column
Toggle whether to show the "Views" column in the WordPress admin post lists. This provides a quick overview of your most popular content.

## Gutenberg Block

WP Post Views comes with a modern Gutenberg block (`wp-post-views/post-views`) that you can use to display view counts anywhere in your content.

### Using the Block
1. In the Block Editor, click the **+** icon.
2. Search for **Post Views**.
3. Insert the block into your post or page.

![Gutenberg Block](/wp-post-views/screenshot-6.png)
*The "Post Views" Gutenberg block in the block inserter.*

### Rendered Block Preview
Once inserted, the block displays the current post's view count right inside the editor and supports typography and spacing controls in the block sidebar.

![Rendered Post Views Block](/wp-post-views/screenshot-5.png)
*Rendered Post Views block inside the Gutenberg editor.*
