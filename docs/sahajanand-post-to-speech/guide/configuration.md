# Configuration

Configure default voices, speech model selection, and generation mode under **Settings** → **Sahajanand Post to Speech**.

![Plugin Settings Preview](/sahajanand-post-to-speech/screenshot-3.png)
*Sahajanand Post to Speech settings screen in wp-admin.*

---

## General Settings

| Setting | Description | Default |
| :--- | :--- | :--- |
| **Generation Mode** | Choose **Browser (WASM)** to synthesize audio in the editor browser or **API** to use a self-hosted HTTP TTS service. | `Browser` |
| **Browser Model** | Select the KittenTTS Hugging Face model repository downloaded and cached by the browser in Browser mode. | `KittenML/kitten-tts-nano-0.8-int8` |
| **Default Voice** | Default voice preselected when inserting a new block (`Bella`, `Jasper`, `Luna`, `Bruno`, `Rosie`, `Hugo`, `Kiki`, `Leo`). | `Bella` |

---

## API Mode Settings

When **Generation Mode** is set to **API**, configure your external TTS service:

- **API URL:** Base URL or endpoint of your self-hosted HTTP TTS service that accepts JSON and returns WAV audio.
- **API Key:** Optional bearer/API key stored securely in WordPress options on the server (never exposed to frontend visitors).
- **Price per Request:** Optional informational rate displayed in the block sidebar when generating in API mode.

---

## Block Sidebar Controls

![Block settings sidebar](/sahajanand-post-to-speech/screenshot-2.png)
*Custom text mode with Audio source and Voice settings in the block inspector.*

| Control | Options | Description |
| :--- | :--- | :--- |
| **Text source** | `Post content`, `Custom text` | Read the full post text or type custom narration text. |
| **Voice** | 8 built-in voices | Select the speaker voice for synthesis. |
| **Speed** | `0.5` – `2.0` | Adjust speech playback rate in `0.1` increments. |
