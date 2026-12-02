# Shortcode Guide

The `[instagram_post_grid]` shortcode allows you to embed your Instagram gallery anywhere in WordPress—including classic editors, widgets, theme templates, and popular visual page builders.

---

## 📌 Basic Usage

Using your saved Instagram Graph API token (**Settings → Social Gallery Block**):

```text
[instagram_post_grid source="graph_api"]
```

Or using an RSS/JSON feed URL or public username:

```text
[instagram_post_grid source="feed" feed_url="https://example.com/instagram-feed.json"]
```

```text
[instagram_post_grid username="nasa"]
```

---

## ⚙️ Available Attributes

| Attribute | Description | Accepted Values | Default |
| :--- | :--- | :--- | :--- |
| `source` | Data source mode. | `username`, `graph_api`, `feed` | `username` |
| `username` | Public Instagram handle (used when `source="username"`). | Valid username (with or without `@`) | `""` |
| `feed_url` | RSS, Atom, or JSON Feed URL (used when `source="feed"`). | Valid HTTP/HTTPS URL | `""` |
| `columns` | Number of columns in the grid. | `1` to `8` | `4` |
| `count` | Number of posts to display. | `1` to `12` | `12` |
| `cropped` | Square-crop photos to a 1:1 aspect ratio. | `yes`, `no` | `yes` |
| `showFollowers` | Display a follower count badge above the gallery. | `true`, `false` | `false` |

---

## 📋 Examples

### 1. Graph API 3-Column Grid with Follower Count
```text
[instagram_post_grid source="graph_api" columns="3" count="6" showFollowers="true"]
```

### 2. Compact RSS/JSON Bridge Widget
```text
[instagram_post_grid source="feed" feed_url="https://example.com/feed.json" columns="2" count="4"]
```

### 3. Uncropped Photos in Original Aspect Ratio
```text
[instagram_post_grid source="graph_api" columns="4" count="8" cropped="no"]
```

### 4. Direct PHP Theme Template Integration
```php
<?php echo do_shortcode( '[instagram_post_grid source="graph_api" columns="4" count="8" showFollowers="true"]' ); ?>
```

---

## 🛠️ Page Builder Compatibility

The shortcode is compatible with all major WordPress page builders:

- **Elementor:** Drag the **Shortcode** widget into any column and paste your shortcode.
- **Divi Builder:** Insert a **Code** or **Text** module and paste your shortcode.
- **WPBakery:** Add a **Raw HTML** or **Text Block** element with the shortcode.
- **Classic Editor:** Paste the shortcode directly into the visual or text editor.
- **Gutenberg:** Insert a standard **Shortcode** core block.
