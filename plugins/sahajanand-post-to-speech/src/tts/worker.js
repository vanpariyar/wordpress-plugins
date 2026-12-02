/* eslint-env worker */

import { KittenTTSEngine } from './core';

const DEFAULT_KITTENTTS_SCRIPT_URL =
	'/wp-content/plugins/sahajanand-post-to-speech/assets/vendor/kittentts/kittentts-web.js';

/**
 * Load KittenTTS Web SDK inside a classic Web Worker via importScripts.
 *
 * @param {Object} [settings] Plugin runtime settings.
 * @return {Object} KittenTTSWeb namespace.
 */
export function loadKittenTTSInWorker( settings = {} ) {
	if ( self.KittenTTSWeb ) {
		return self.KittenTTSWeb;
	}

	const scriptUrl =
		settings?.kittenTtsScriptUrl || DEFAULT_KITTENTTS_SCRIPT_URL;

	if ( typeof self.importScripts !== 'function' ) {
		throw new Error(
			'Web Worker importScripts is not available to load KittenTTS Web SDK.'
		);
	}

	self.importScripts( scriptUrl );

	if ( ! self.KittenTTSWeb ) {
		throw new Error( 'Failed to initialize KittenTTS Web SDK.' );
	}

	return self.KittenTTSWeb;
}

/**
 * Convert a Uint8Array WAV payload into a standalone transferable ArrayBuffer.
 *
 * @param {Uint8Array} wavBytes Encoded WAV bytes.
 * @return {ArrayBuffer} Standalone ArrayBuffer safe to transfer.
 */
export function toTransferableBuffer( wavBytes ) {
	if (
		wavBytes instanceof Uint8Array &&
		wavBytes.byteOffset === 0 &&
		wavBytes.byteLength === wavBytes.buffer.byteLength
	) {
		return wavBytes.buffer;
	}

	return Uint8Array.from( wavBytes ).buffer;
}

/**
 * Create a sequential message handler for the TTS Web Worker.
 *
 * @param {Function} postMessageFn Post message callback `(data, transfer) => void`.
 * @param {Function} [loadSdkFn]   Async or sync KittenTTS SDK loader.
 * @return {Function} Event handler accepting a MessageEvent or `{ data }`.
 */
export function createWorkerMessageHandler(
	postMessageFn,
	loadSdkFn = loadKittenTTSInWorker
) {
	const engine = new KittenTTSEngine( {}, loadSdkFn );
	let queue = Promise.resolve();

	const processMessage = async ( data ) => {
		if ( ! data || typeof data !== 'object' ) {
			return;
		}

		const { id, type, payload = {} } = data;

		try {
			if ( type === 'generate' ) {
				const { text, voice, speed, settings = {} } = payload;

				engine.updateSettings( settings );
				postMessageFn( {
					id,
					type: 'progress',
					message: 'Preparing speech model…',
				} );

				const wavBytes = await engine.generateWavBytes(
					text,
					voice,
					speed,
					( message ) => {
						postMessageFn( {
							id,
							type: 'progress',
							message,
						} );
					}
				);

				const wavBuffer = toTransferableBuffer( wavBytes );
				postMessageFn( { id, type: 'result', wavBuffer }, [
					wavBuffer,
				] );
				return;
			}

			if ( type === 'dispose' ) {
				await engine.dispose();
				postMessageFn( { id, type: 'disposed' } );
			}
		} catch ( err ) {
			postMessageFn( {
				id,
				type: 'error',
				message:
					err?.message ||
					'Audio generation failed in background worker.',
			} );
		}
	};

	return ( event ) => {
		const task = () => processMessage( event?.data );
		queue = queue.then( task, task );
		return queue;
	};
}

if (
	typeof WorkerGlobalScope !== 'undefined' &&
	typeof self !== 'undefined' &&
	self instanceof WorkerGlobalScope
) {
	self.onmessage = createWorkerMessageHandler( ( data, transfer ) =>
		self.postMessage( data, transfer )
	);
}
