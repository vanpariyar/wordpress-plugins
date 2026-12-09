=== Sahajanand Post to Speech – Free Text to Speech & Audio Player ===
Contributors: vanpariyar, alkesh7
Donate link: https://vanpariyar.github.io
Tags: text-to-speech, tts, audio, gutenberg, accessibility
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Convert WordPress posts to natural text-to-speech (TTS) audio with a Gutenberg block. Generate speech free in your browser or via your own TTS API.

== Description ==

**Sahajanand Post to Speech** is a free WordPress **text-to-speech (TTS)** plugin that turns blog posts, articles, and custom text into natural-sounding audio. Add the **Sahajanand Post To Speech** Gutenberg block, generate speech from your post content, and visitors get a clean audio player — no duplicated post text is shown on the frontend.

Improve site **accessibility**, boost reader engagement, and let visitors listen to your articles as audio with zero monthly subscriptions.

**Key Features**

* **Text to Speech Gutenberg Block** — convert entire blog posts or custom text to spoken audio directly inside the block editor.
* **Free Browser TTS (WASM + Web Worker)** — synthesize speech locally in your browser using ONNX Runtime Web and the bundled KittenTTS Web SDK with no server-side TTS engine required.
* **Optional Self-Hosted TTS API Mode** — proxy requests from WordPress to your own KittenTTS-compatible HTTP API for long posts or low-powered devices while keeping your API key on the server.
* **8 Built-In Voices & Speed Control** — choose from 8 natural voices (`Bella`, `Jasper`, `Luna`, `Bruno`, `Rosie`, `Hugo`, `Kiki`, `Leo`) and adjust playback speed (`0.5x` – `2.0x`).
* **Media Library Storage** — generated WAV audio is uploaded directly to your WordPress Media Library for fast, reliable frontend playback.
* **Clean Audio Player** — visitors see only the embedded WordPress audio player on the frontend.

**Generation modes**

* **Browser (WASM)** — runs inside the editor using ONNX Runtime Web and a dedicated Web Worker (`tts-worker.js`) so the UI stays responsive. Speech models are downloaded once and cached in the browser.
* **API** — proxies requests via `wp_remote_post()` to a compatible HTTP TTS service you host. Useful for long-form articles or teams sharing one API server.

**Use Cases**

* Audio blog posts and listenable news articles
* Accessibility enhancements for visually impaired or auditory readers
* Podcast-style article narration without external SaaS fees


### Tutorial

[youtube https://youtu.be/V0eXbLQloZM]

### Documentation & Contribute

User guides and documentation:
https://vanpariyar.github.io/wordpress-plugins/sahajanand-post-to-speech/

Development happens on GitHub. Bug reports, feature requests, and pull requests are welcome:
https://github.com/vanpariyar/wordpress-plugins

== Credits ==

This plugin uses the open-source [KittenTTS](https://github.com/KittenML/KittenTTS) speech synthesis models and [KittenTTS-web](https://github.com/KittenML/KittenTTS-web) SDK from [KittenML](https://github.com/KittenML).

Sahajanand Post to Speech is developed independently and is **not affiliated with, endorsed by, or sponsored by KittenML**.

== External services ==

This plugin may contact the following third-party services when generating audio:

**Browser mode (editor only)**

* [KittenTTS-web](https://github.com/KittenML/KittenTTS-web) / [Hugging Face](https://huggingface.co/) — downloads selected speech model files on first generation and caches them locally in the browser Cache API. KittenTTS Web SDK ships bundled inside the plugin.

**API mode (server-side, when configured)**

* Your configured TTS API URL — WordPress sends post text and receives WAV audio. Only the site administrator configures this URL and API key.

No data is sent to external services on the public frontend unless you use API mode during generation in the editor.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/sahajanand-post-to-speech/` or install from the WordPress plugin directory.
2. Activate the plugin through the **Plugins** screen.
3. Go to **Settings → Sahajanand Post to Speech** and choose **Browser** or **API** mode.
4. Edit a post, add the **Sahajanand Post To Speech** block, and click **Generate audio**.

== Frequently Asked Questions ==

= Can I convert an entire blog post to audio? =

Yes. Set **Text source** to **Post content** in the block sidebar. The block reads the full post text when you generate audio.

= Is post text shown on the frontend? =

No. Only the audio player is displayed to visitors.

= Can I migrate from an older “Post to Speech” install? =

This release uses the folder slug `sahajanand-post-to-speech` and block namespace `sahajanand-post-to-speech/post-audio`. Deactivate and remove any old plugin folder, install this version, then re-add the **Sahajanand Post To Speech** block to your posts. Plugin settings are preserved when option keys match.

= Which mode should I use? =

Use **Browser** on modern desktops with a good internet connection for the first model download. Use **API** if you host a compatible TTS HTTP service or need server-side generation.

= Where do I get an API service? =

API mode expects a REST API that accepts JSON and returns WAV audio. You can self-host a service using the open-source [KittenTTS](https://github.com/KittenML/KittenTTS) project.

= Does this work on shared hosting? =

Yes. Browser mode needs no special server software. API mode only requires `wp_remote_post()` outbound HTTP access to your API URL.

== Screenshots ==

1. Inserting the Sahajanand Post To Speech block in the Gutenberg editor
2. Custom text mode with Audio source and Voice settings in the block sidebar
3. Plugin Settings screen — Generation Mode, Browser model, and Default voice
4. Post content preview mode with Audio source and Voice settings in the block sidebar

== Changelog ==

= 1.1.0 =
* Migrated browser TTS engine to the bundled KittenTTS Web SDK (`kittentts-web.js`).
* Moved browser audio synthesis into a dedicated Web Worker (`TTSWorkerClient` / `tts-worker.js`) for improved UI responsiveness and progress reporting.
* Added automated Playwright E2E and JS unit test suites for the block editor, settings, frontend player, and TTS worker.

= 1.0.2 =
* Confirmed compatibility with WordPress 7.0.
* Hardened the audio upload REST handler and tidied code comments for readability (no functional changes).
* Coding-standards cleanup (WordPress-Extra/PHPCS) across plugin files.

= 1.0.0 =
* Initial release of **Sahajanand Post to Speech**.
* **Sahajanand Post To Speech** Gutenberg block — convert post content or custom text to audio.
* Browser (WASM) generation with ONNX Runtime Web and bundled eSpeak-NG.
* Optional API mode for server-side generation via a compatible TTS HTTP service.
* Eight voices, adjustable speed, and audio saved to the media library.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
