import { loadKittenTTSWeb, ensureRuntimeWasm } from './runtime-loader';
import {
	KittenTTSEngine as BaseKittenTTSEngine,
	normalizeModelId,
	normalizeVoiceId,
} from './core';

export { normalizeModelId, normalizeVoiceId };

let engineInstance = null;

export class KittenTTSEngine extends BaseKittenTTSEngine {
	constructor( settings = {} ) {
		super( settings, loadKittenTTSWeb );
	}

	static getInstance( settings = {} ) {
		if ( ! engineInstance ) {
			engineInstance = new KittenTTSEngine( settings );
		} else {
			engineInstance.updateSettings( settings );
		}

		return engineInstance;
	}
}

/**
 * Generate speech WAV audio blob using KittenTTS Web SDK in a dedicated Web Worker
 * (falling back to the main thread only when Web Workers are unavailable).
 *
 * @param {string}   text         Input text.
 * @param {string}   [voice]      Voice name.
 * @param {number}   [speed]      Speed multiplier.
 * @param {Object}   [settings]   Plugin runtime settings.
 * @param {Function} [onProgress] Progress status callback.
 * @return {Promise<Blob>} Audio blob.
 */
export async function generateSpeechBlob(
	text,
	voice,
	speed,
	settings = {},
	onProgress
) {
	const runtimeSettings = {
		...settings,
		...( typeof window !== 'undefined'
			? window.sahajanandPostToSpeechSettings || {}
			: {} ),
	};

	await ensureRuntimeWasm( runtimeSettings );

	if ( typeof Worker !== 'undefined' ) {
		try {
			const { generateSpeechInWorker } = await import(
				'./worker-client'
			);
			return await generateSpeechInWorker(
				text,
				voice,
				speed,
				runtimeSettings,
				onProgress
			);
		} catch ( err ) {
			if ( ! err?.workerInitFailed ) {
				throw err;
			}
		}
	}

	const engine = KittenTTSEngine.getInstance( runtimeSettings );
	onProgress?.( 'Preparing speech model…' );

	return engine.generate( text, voice, speed, onProgress );
}
