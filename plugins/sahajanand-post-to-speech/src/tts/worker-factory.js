/* global Worker */

/**
 * Instantiate the dedicated TTS Web Worker.
 *
 * Kept separate so Jest unit tests can mock worker creation without parsing import.meta.url.
 *
 * @return {Worker} Dedicated Web Worker instance.
 */
export function createTTSWorker() {
	return new Worker(
		new URL(
			/* webpackChunkName: "tts-worker" */ './worker.js',
			import.meta.url
		)
	);
}
