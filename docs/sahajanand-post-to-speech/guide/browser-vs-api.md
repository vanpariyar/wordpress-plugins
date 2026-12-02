# Browser vs API Mode

Sahajanand Post to Speech supports two audio synthesis engines depending on your hosting and workflow needs.

---

## Browser Mode (WASM + Web Worker)

Browser mode runs entirely inside the editor's browser tab using **ONNX Runtime Web** and the bundled **KittenTTS Web SDK** inside a dedicated Web Worker (`tts-worker.js`) so the WordPress editor UI stays responsive during synthesis.

- **No Server Software Needed:** Works on standard shared WordPress hosting.
- **First-Use Model Download:** On first generation, the selected KittenTTS model files are downloaded from Hugging Face and cached locally in the browser's Cache API.
- **Privacy:** Your draft text is processed locally in your browser rather than sent to an external TTS server.

---

## API Mode (Server-Side HTTP TTS)

API mode sends text from WordPress's server (`wp_remote_post()`) to a compatible HTTP TTS service you host and saves the returned WAV audio to the Media Library.

- **Best For:** Very long posts, slower client devices, or centralized team billing/control.
- **Server-Side Secrets:** Your API URL and API key remain on the WordPress server.
- **Self-Hosting:** You can run the included Docker KittenTTS API service or any compatible REST service built with [KittenTTS](https://github.com/KittenML/KittenTTS).

---

## Comparison

| Feature | Browser Mode (WASM) | API Mode (HTTP) |
| :--- | :--- | :--- |
| **Extra Server Required** | No | Yes (self-hosted TTS API) |
| **Works on Shared Hosting** | Yes | Yes (needs outbound `wp_remote_post()`) |
| **Model Download** | Cached in editor browser | Hosted on your API server |
| **Editor UI Thread** | Offloaded to Web Worker | Handled on API server |
| **Public Frontend Requests** | None (plays saved Media Library WAV) | None (plays saved Media Library WAV) |
