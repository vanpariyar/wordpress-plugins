=== Sahajanand Post to Speech - Free Text to Speech Plugin ===
Contributors: vanpariyar, alkesh7
Donate link: https://vanpariyar.github.io
Tags: audio, text-to-speech, gutenberg, speech, blog
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Convert posts into natural-sounding audio with a Gutenberg block — generate speech in the browser or via your own TTS API, no subscription needed.

== Description ==

Sahajanand Post to Speech helps you convert WordPress posts into listenable audio. Add the **Sahajanand Post To Speech** block, generate speech from your post content, and visitors get a simple audio player — no post text is shown on the frontend.

**Features**

* Gutenberg block for post-to-audio conversion
* **Post content** or **custom text** as the audio source
* Frontend shows only the audio player (no duplicated post text)
* Browser (WASM) or external API generation modes
* 8 built-in voices with adjustable speed
* Generated audio saved to the WordPress media library

**Generation modes**

* **Browser (WASM)** — runs in the block editor using ONNX Runtime Web. No server-side TTS engine required. Speech models are downloaded on first use.
* **API** — proxies requests to a compatible HTTP TTS API you host. Useful for long posts or low-powered devices. Your API key stays on the server.


### Tutorial

[youtube https://youtu.be/V0eXbLQloZM]

### Contribute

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

1. Sahajanand Post To Speech block in the editor with post content preview
2. Block settings — browser and API mode options
3. Plugin Settings page Preview
4. Block settings — Custom Post Content preview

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
