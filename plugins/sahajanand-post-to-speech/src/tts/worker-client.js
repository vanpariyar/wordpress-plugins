import { createTTSWorker } from './worker-factory';

/**
 * Resolve a possibly relative URL against the current window origin.
 *
 * @param {string} [rawUrl] Candidate URL.
 * @return {string|undefined} Resolved absolute URL, or undefined when empty.
 */
function resolveUrl( rawUrl ) {
	if ( ! rawUrl || typeof rawUrl !== 'string' ) {
		return undefined;
	}

	if ( typeof window === 'undefined' || ! window.location?.href ) {
		return rawUrl;
	}

	try {
		return new URL( rawUrl, window.location.href ).href;
	} catch {
		return rawUrl;
	}
}

/**
 * Extract structured-clone-safe TTS settings for the Web Worker.
 *
 * @param {Object} [settings] Plugin runtime settings.
 * @return {Object} Sanitized settings object.
 */
export function sanitizeWorkerSettings( settings = {} ) {
	return {
		modelRepo: settings.modelRepo || '',
		kittenTtsScriptUrl: resolveUrl( settings.kittenTtsScriptUrl ),
		onnxWasmUrl: resolveUrl( settings.onnxWasmUrl ),
		runtimeWasmInstalled: Boolean( settings.runtimeWasmInstalled ),
	};
}

/**
 * Manages a persistent dedicated Web Worker for KittenTTS audio synthesis.
 */
export class TTSWorkerClient {
	/**
	 * @param {Function} [createWorkerFn] Factory returning a Worker instance.
	 */
	constructor( createWorkerFn = createTTSWorker ) {
		this.createWorkerFn = createWorkerFn;
		this.worker = null;
		this.nextId = 1;
		this.pending = new Map();
	}

	/**
	 * Lazily instantiate the Web Worker and bind event handlers.
	 *
	 * @return {Worker} Active Web Worker.
	 */
	ensureWorker() {
		if ( this.worker ) {
			return this.worker;
		}

		let worker;
		try {
			worker = this.createWorkerFn();
		} catch ( err ) {
			err.workerInitFailed = true;
			throw err;
		}

		worker.onmessage = ( event ) => this.handleMessage( event );
		worker.onerror = ( event ) => {
			const message =
				event?.message || 'TTS background worker encountered an error.';
			this.handleFailure( new Error( message ) );
		};
		worker.onmessageerror = () => {
			this.handleFailure(
				new Error( 'Failed to receive audio data from TTS worker.' )
			);
		};

		this.worker = worker;
		return this.worker;
	}

	/**
	 * Route messages received from the Web Worker.
	 *
	 * @param {MessageEvent} event Worker message event.
	 */
	handleMessage( event ) {
		const data = event?.data;
		if ( ! data || typeof data !== 'object' ) {
			return;
		}

		const { id, type, message, wavBuffer } = data;
		const entry = this.pending.get( id );

		if ( ! entry ) {
			return;
		}

		if ( type === 'progress' ) {
			entry.onProgress?.( message );
			return;
		}

		this.pending.delete( id );

		if ( type === 'result' ) {
			entry.resolve( new Blob( [ wavBuffer ], { type: 'audio/wav' } ) );
			return;
		}

		if ( type === 'error' ) {
			entry.reject(
				new Error(
					message || 'Audio generation failed in background worker.'
				)
			);
		}
	}

	/**
	 * Reject all pending tasks and reset a failed worker instance.
	 *
	 * @param {Error} err Failure reason.
	 */
	handleFailure( err ) {
		const entries = Array.from( this.pending.values() );
		this.pending.clear();

		if ( this.worker ) {
			this.worker.terminate?.();
			this.worker = null;
		}

		entries.forEach( ( entry ) => entry.reject( err ) );
	}

	/**
	 * Run speech synthesis in the Web Worker and return a WAV Blob.
	 *
	 * @param {string}   text         Input text.
	 * @param {string}   [voice]      Voice name.
	 * @param {number}   [speed]      Speed multiplier.
	 * @param {Object}   [settings]   Plugin runtime settings.
	 * @param {Function} [onProgress] Progress status callback.
	 * @return {Promise<Blob>} Audio blob.
	 */
	generate( text, voice, speed, settings = {}, onProgress ) {
		const worker = this.ensureWorker();
		const id = this.nextId++;

		return new Promise( ( resolve, reject ) => {
			this.pending.set( id, { resolve, reject, onProgress } );

			try {
				worker.postMessage( {
					id,
					type: 'generate',
					payload: {
						text,
						voice,
						speed,
						settings: sanitizeWorkerSettings( settings ),
					},
				} );
			} catch ( postErr ) {
				this.pending.delete( id );
				reject( postErr );
			}
		} );
	}

	/**
	 * Terminate the active Web Worker and reject any in-flight requests.
	 */
	dispose() {
		this.handleFailure( new Error( 'TTS worker was terminated.' ) );
	}
}

let workerClientInstance = null;

/**
 * Get the shared TTSWorkerClient singleton.
 *
 * @return {TTSWorkerClient} Shared worker client.
 */
export function getWorkerClient() {
	if ( ! workerClientInstance ) {
		workerClientInstance = new TTSWorkerClient();
	}

	return workerClientInstance;
}

/**
 * Generate speech WAV audio blob inside the dedicated Web Worker.
 *
 * @param {string}   text         Input text.
 * @param {string}   [voice]      Voice name.
 * @param {number}   [speed]      Speed multiplier.
 * @param {Object}   [settings]   Plugin runtime settings.
 * @param {Function} [onProgress] Progress status callback.
 * @return {Promise<Blob>} Audio blob.
 */
export function generateSpeechInWorker(
	text,
	voice,
	speed,
	settings = {},
	onProgress
) {
	return getWorkerClient().generate(
		text,
		voice,
		speed,
		settings,
		onProgress
	);
}

/**
 * Terminate the shared Web Worker if running.
 */
export function disposeTTSWorker() {
	if ( workerClientInstance ) {
		workerClientInstance.dispose();
		workerClientInstance = null;
	}
}
