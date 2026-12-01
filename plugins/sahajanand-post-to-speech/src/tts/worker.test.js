import {
	createWorkerMessageHandler,
	loadKittenTTSInWorker,
	toTransferableBuffer,
} from './worker';

describe( 'toTransferableBuffer', () => {
	it( 'returns the underlying buffer when the Uint8Array covers the full buffer', () => {
		const bytes = new Uint8Array( [ 1, 2, 3, 4 ] );
		expect( toTransferableBuffer( bytes ) ).toBe( bytes.buffer );
	} );

	it( 'copies a subview into an isolated ArrayBuffer', () => {
		const backing = new Uint8Array( [ 0, 10, 20, 30, 40 ] );
		const view = backing.subarray( 1, 4 );
		const result = toTransferableBuffer( view );

		expect( result ).not.toBe( backing.buffer );
		expect( Array.from( new Uint8Array( result ) ) ).toEqual( [
			10, 20, 30,
		] );
	} );
} );

describe( 'loadKittenTTSInWorker', () => {
	const originalImportScripts = global.self.importScripts;

	afterEach( () => {
		global.self.importScripts = originalImportScripts;
		delete global.self.KittenTTSWeb;
	} );

	it( 'loads KittenTTSWeb via importScripts using settings.kittenTtsScriptUrl', () => {
		const sdk = { KittenTTS: {} };
		global.self.importScripts = jest.fn( () => {
			global.self.KittenTTSWeb = sdk;
		} );

		const loaded = loadKittenTTSInWorker( {
			kittenTtsScriptUrl: 'https://example.com/kittentts-web.js',
		} );

		expect( global.self.importScripts ).toHaveBeenCalledWith(
			'https://example.com/kittentts-web.js'
		);
		expect( loaded ).toBe( sdk );
	} );

	it( 'throws when importScripts is missing', () => {
		delete global.self.importScripts;

		expect( () => loadKittenTTSInWorker( {} ) ).toThrow(
			'Web Worker importScripts is not available'
		);
	} );
} );

describe( 'createWorkerMessageHandler', () => {
	it( 'runs synthesis off-thread, streams progress, and transfers WAV buffer', async () => {
		const postMessage = jest.fn();
		const wavBytes = new Uint8Array( [ 82, 73, 70, 70 ] );
		const mockGenerate = jest.fn().mockResolvedValue( {
			wavData: () => wavBytes,
		} );
		const mockCreate = jest.fn( async ( _opts, onSdkProgress ) => {
			onSdkProgress( 0.5, { stage: 'downloading', asset: 'model.onnx' } );
			onSdkProgress( 1, { stage: 'complete' } );
			return {
				generate: mockGenerate,
				dispose: jest.fn().mockResolvedValue(),
			};
		} );

		const handler = createWorkerMessageHandler( postMessage, () => ( {
			KittenTTS: { create: mockCreate },
		} ) );

		await handler( {
			data: {
				id: 7,
				type: 'generate',
				payload: {
					text: 'Hello worker',
					voice: 'Jasper',
					speed: 1.25,
					settings: {
						modelRepo: 'KittenML/kitten-tts-nano-0.8-fp32',
						onnxWasmUrl: 'https://example.com/onnx',
					},
				},
			},
		} );

		expect( mockCreate ).toHaveBeenCalledWith(
			{
				model: 'nano',
				analytics: false,
				ortWasmPath: 'https://example.com/onnx',
			},
			expect.any( Function )
		);
		expect( mockGenerate ).toHaveBeenCalledWith( 'Hello worker', {
			voice: 'jasper',
			speed: 1.25,
		} );

		expect( postMessage ).toHaveBeenCalledWith( {
			id: 7,
			type: 'progress',
			message: 'Preparing speech model…',
		} );
		expect( postMessage ).toHaveBeenCalledWith( {
			id: 7,
			type: 'progress',
			message: 'Downloading model (model.onnx)… 50%',
		} );
		expect( postMessage ).toHaveBeenCalledWith( {
			id: 7,
			type: 'progress',
			message: 'Synthesizing speech…',
		} );
		expect( postMessage ).toHaveBeenLastCalledWith(
			{
				id: 7,
				type: 'result',
				wavBuffer: wavBytes.buffer,
			},
			[ wavBytes.buffer ]
		);
	} );

	it( 'posts an error response when generation fails', async () => {
		const postMessage = jest.fn();
		const handler = createWorkerMessageHandler( postMessage, () => {
			throw new Error( 'SDK load failed' );
		} );

		await handler( {
			data: {
				id: 3,
				type: 'generate',
				payload: {
					text: 'Fail',
					voice: 'Bella',
					speed: 1,
					settings: {},
				},
			},
		} );

		expect( postMessage ).toHaveBeenLastCalledWith( {
			id: 3,
			type: 'error',
			message: 'SDK load failed',
		} );
	} );

	it( 'disposes the engine on dispose message', async () => {
		const postMessage = jest.fn();
		const mockDispose = jest.fn().mockResolvedValue();
		const handler = createWorkerMessageHandler( postMessage, () => ( {
			KittenTTS: {
				create: jest.fn().mockResolvedValue( {
					generate: jest.fn().mockResolvedValue( {
						wavData: () => new Uint8Array( [ 1 ] ),
					} ),
					dispose: mockDispose,
				} ),
			},
		} ) );

		await handler( {
			data: {
				id: 1,
				type: 'generate',
				payload: { text: 'Hi', voice: 'Bella', speed: 1, settings: {} },
			},
		} );
		await handler( { data: { id: 2, type: 'dispose' } } );

		expect( mockDispose ).toHaveBeenCalledTimes( 1 );
		expect( postMessage ).toHaveBeenLastCalledWith( {
			id: 2,
			type: 'disposed',
		} );
	} );
} );
