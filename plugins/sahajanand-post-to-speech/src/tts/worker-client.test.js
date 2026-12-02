import { TTSWorkerClient, sanitizeWorkerSettings } from './worker-client';

jest.mock( './worker-factory', () => ( {
	createTTSWorker: jest.fn(),
} ) );

function createMockWorker() {
	return {
		postMessage: jest.fn(),
		terminate: jest.fn(),
		onmessage: null,
		onerror: null,
		onmessageerror: null,
	};
}

describe( 'sanitizeWorkerSettings', () => {
	it( 'extracts serializable fields and resolves relative URLs', () => {
		const sanitized = sanitizeWorkerSettings( {
			modelRepo: 'KittenML/kitten-tts-micro-0.8',
			kittenTtsScriptUrl:
				'/wp-content/plugins/sahajanand-post-to-speech/assets/vendor/kittentts/kittentts-web.js',
			onnxWasmUrl:
				'/wp-content/plugins/sahajanand-post-to-speech/assets/vendor/onnxruntime-web',
			runtimeWasmInstalled: 1,
			nonCloneableFn: () => {},
		} );

		expect( sanitized ).toEqual( {
			modelRepo: 'KittenML/kitten-tts-micro-0.8',
			kittenTtsScriptUrl:
				'http://localhost/wp-content/plugins/sahajanand-post-to-speech/assets/vendor/kittentts/kittentts-web.js',
			onnxWasmUrl:
				'http://localhost/wp-content/plugins/sahajanand-post-to-speech/assets/vendor/onnxruntime-web',
			runtimeWasmInstalled: true,
		} );
		expect( sanitized.nonCloneableFn ).toBeUndefined();
	} );
} );

describe( 'TTSWorkerClient', () => {
	it( 'forwards progress updates and resolves with an audio/wav Blob', async () => {
		const mockWorker = createMockWorker();
		const createWorkerFn = jest.fn( () => mockWorker );
		const client = new TTSWorkerClient( createWorkerFn );
		const onProgress = jest.fn();

		const promise = client.generate(
			'Hello from worker',
			'Bella',
			1.0,
			{ modelRepo: 'nano' },
			onProgress
		);

		expect( createWorkerFn ).toHaveBeenCalledTimes( 1 );
		expect( mockWorker.postMessage ).toHaveBeenCalledWith( {
			id: 1,
			type: 'generate',
			payload: {
				text: 'Hello from worker',
				voice: 'Bella',
				speed: 1.0,
				settings: {
					modelRepo: 'nano',
					kittenTtsScriptUrl: undefined,
					onnxWasmUrl: undefined,
					runtimeWasmInstalled: false,
				},
			},
		} );

		mockWorker.onmessage( {
			data: {
				id: 1,
				type: 'progress',
				message: 'Synthesizing speech…',
			},
		} );
		expect( onProgress ).toHaveBeenCalledWith( 'Synthesizing speech…' );

		const wavBuffer = new Uint8Array( [ 1, 2, 3, 4 ] ).buffer;
		mockWorker.onmessage( {
			data: { id: 1, type: 'result', wavBuffer },
		} );

		const blob = await promise;
		expect( blob ).toBeInstanceOf( Blob );
		expect( blob.type ).toBe( 'audio/wav' );
		expect( blob.size ).toBe( 4 );
	} );

	it( 'reuses the same worker across sequential requests and rejects on worker error messages', async () => {
		const mockWorker = createMockWorker();
		const createWorkerFn = jest.fn( () => mockWorker );
		const client = new TTSWorkerClient( createWorkerFn );

		const first = client.generate( 'First', 'Bella', 1.0, {} );
		mockWorker.onmessage( {
			data: { id: 1, type: 'error', message: 'Model failed' },
		} );
		await expect( first ).rejects.toThrow( 'Model failed' );

		const second = client.generate( 'Second', 'Jasper', 1.0, {} );
		expect( createWorkerFn ).toHaveBeenCalledTimes( 1 );

		mockWorker.onmessage( {
			data: {
				id: 2,
				type: 'result',
				wavBuffer: new Uint8Array( [ 9, 8 ] ).buffer,
			},
		} );
		const blob = await second;
		expect( blob.size ).toBe( 2 );
	} );

	it( 'terminates and resets the worker on fatal onerror so the next call spawns a fresh worker', async () => {
		const worker1 = createMockWorker();
		const worker2 = createMockWorker();
		const createWorkerFn = jest
			.fn()
			.mockReturnValueOnce( worker1 )
			.mockReturnValueOnce( worker2 );
		const client = new TTSWorkerClient( createWorkerFn );

		const first = client.generate( 'Crash', 'Bella', 1.0, {} );
		worker1.onerror( { message: 'Worker crashed' } );

		await expect( first ).rejects.toThrow( 'Worker crashed' );
		expect( worker1.terminate ).toHaveBeenCalledTimes( 1 );

		const second = client.generate( 'Recover', 'Bella', 1.0, {} );
		expect( createWorkerFn ).toHaveBeenCalledTimes( 2 );

		worker2.onmessage( {
			data: {
				id: 2,
				type: 'result',
				wavBuffer: new Uint8Array( [ 5 ] ).buffer,
			},
		} );
		const blob = await second;
		expect( blob.size ).toBe( 1 );
	} );

	it( 'tags worker instantiation failures with workerInitFailed', async () => {
		const client = new TTSWorkerClient( () => {
			throw new Error( 'Blocked by CSP' );
		} );

		let caught;
		try {
			await client.generate( 'Test', 'Bella', 1.0, {} );
		} catch ( err ) {
			caught = err;
		}

		expect( caught ).toBeInstanceOf( Error );
		expect( caught.message ).toBe( 'Blocked by CSP' );
		expect( caught.workerInitFailed ).toBe( true );
	} );

	it( 'terminates the worker and rejects in-flight requests on dispose', async () => {
		const mockWorker = createMockWorker();
		const client = new TTSWorkerClient( () => mockWorker );

		const pending = client.generate( 'In flight', 'Bella', 1.0, {} );
		client.dispose();

		await expect( pending ).rejects.toThrow( 'TTS worker was terminated.' );
		expect( mockWorker.terminate ).toHaveBeenCalledTimes( 1 );
	} );
} );
