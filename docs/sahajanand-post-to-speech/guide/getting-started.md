# Getting Started

**Sahajanand Post to Speech** converts WordPress post content or custom text into natural-sounding audio and embeds a clean audio player using a Gutenberg block.

---

## Requirements

- **WordPress:** 6.0 or higher (tested up to 7.0)
- **PHP:** 7.4 or higher
- **Browser Mode:** Modern desktop or mobile browser with WebAssembly (WASM) and Web Worker support

---

## Installation

### Method 1: WordPress Plugin Directory (Recommended)
1. In your WordPress Dashboard, go to **Plugins** → **Add New Plugin**.
2. Search for **"Sahajanand Post to Speech"**.
3. Click **Install Now**, then **Activate**.

### Method 2: Manual ZIP Upload
1. Download the latest release ZIP from [WordPress.org](https://wordpress.org/plugins/sahajanand-post-to-speech/) or [GitHub Releases](https://github.com/vanpariyar/wordpress-plugins/releases).
2. Go to **Plugins** → **Add New Plugin** → **Upload Plugin**.
3. Upload the `.zip` file, click **Install Now**, and activate the plugin.

---

## Quick Start

1. Go to **Settings** → **Sahajanand Post to Speech** and choose your generation mode (**Browser** is selected by default).
2. Open or create a post in the Gutenberg Block Editor.
3. Click **+** and insert the **Sahajanand Post To Speech** block.
4. Choose **Post content** or **Custom text** as the **Text source**, pick a **Voice** and **Speed** in the sidebar, and click **Generate audio**.

![Inserting Sahajanand Post To Speech block](/sahajanand-post-to-speech/screenshot-1.png)
*Inserting the Sahajanand Post To Speech block in the Gutenberg editor.*

5. Once synthesis completes, the generated WAV file is uploaded to your Media Library and attached to the block.
6. Publish or update the post — visitors on the frontend see the audio player without duplicated post text.

![Post Content Preview Mode](/sahajanand-post-to-speech/screenshot-4.png)
*Post content preview mode with Audio source and Voice settings in the block sidebar.*
