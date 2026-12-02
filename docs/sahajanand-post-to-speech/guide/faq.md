# Frequently Asked Questions (FAQ)

### Can I convert an entire blog post to audio?
**Yes.** Set **Text source** to **Post content** in the block sidebar. The block extracts the post's plain text and synthesizes audio for it when you click **Generate audio**.

---

### Is post text duplicated on the frontend?
**No.** Only the audio player is rendered for visitors on the frontend.

---

### Where is the generated audio stored?
Once synthesis finishes in either Browser or API mode, the resulting WAV audio is uploaded via the WordPress REST API (`/wp-json/sahajanand-post-to-speech/v1/upload`) and saved directly in your **Media Library**.

---

### Which mode should I choose?
- Choose **Browser** mode if you edit on a modern desktop with a reliable internet connection for the initial model download and want zero server setup.
- Choose **API** mode if you self-host a KittenTTS HTTP service or generate audio for very long posts on low-powered devices.

---

### Does this work on shared hosting?
**Yes.** Browser mode runs in the editor's browser and needs no special PHP extensions or server binaries. API mode only requires standard outbound `wp_remote_post()` HTTP access to your TTS API URL.

---

### Can I migrate from an older “Post to Speech” install?
Version `1.0.0+` uses the plugin slug `sahajanand-post-to-speech` and block namespace `sahajanand-post-to-speech/post-audio`. Deactivate and remove any older folder, install `sahajanand-post-to-speech`, and re-insert the **Sahajanand Post To Speech** block on your posts.
