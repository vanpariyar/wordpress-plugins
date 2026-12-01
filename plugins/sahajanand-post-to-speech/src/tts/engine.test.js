import {
	normalizeModelId,
	normalizeVoiceId,
	generateSpeechBlob,
} from './engine';

const mockGenerateSpeechInWorker = jest.fn();

jest.mock( './worker-client', () => ( {
	generateSpeechInWorker: ( ...args ) =>
		mockGenerateSpeechInWorker( ...args ),
} ) );

describe( 'normalizeModelId', () => {
	it( 'defaults to nano-int8 when empty', () => {
		expect( normalizeModelId() ).toBe( 'nano-int8' );
		expect( normalizeModelId( '' ) ).toBe( 'nano-int8' );
	} );

	it( 'maps Hugging Face repo strings to KittenTTS model IDs', () => {
		expect( normalizeModelId( 'KittenML/kitten-tts-nano-0.8-int8' ) ).toBe(
			'nano-int8'
		);
		expect( normalizeModelId( 'KittenML/kitten-tts-nano-0.8-fp32' ) ).toBe(
			'nano'
		);
		expect( normalizeModelId( 'KittenML/kitten-tts-micro-0.8' ) ).toBe(
			'micro'
		);
		expect( normalizeModelId( 'KittenML/kitten-tts-mini-0.8' ) ).toBe(
			'mini'
		);
	} );

	it( 'accepts short model names directly', () => {
		expect( normalizeModelId( 'nano-int8' ) ).toBe( 'nano-int8' );
		expect( normalizeModelId( 'nano' ) ).toBe( 'nano' );
		expect( normalizeModelId( 'micro' ) ).toBe( 'micro' );
		expect( normalizeModelId( 'mini' ) ).toBe( 'mini' );
	} );
} );

describe( 'normalizeVoiceId', () => {
	it( 'normalizes title-cased voice names to lowercase', () => {
		expect( normalizeVoiceId( 'Bella' ) ).toBe( 'bella' );
		expect( normalizeVoiceId( 'Jasper' ) ).toBe( 'jasper' );
		expect( normalizeVoiceId( 'Luna' ) ).toBe( 'luna' );
		expect( normalizeVoiceId( 'Bruno' ) ).toBe( 'bruno' );
		expect( normalizeVoiceId( 'Rosie' ) ).toBe( 'rosie' );
		expect( normalizeVoiceId( 'Hugo' ) ).toBe( 'hugo' );
		expect( normalizeVoiceId( 'Kiki' ) ).toBe( 'kiki' );
		expect( normalizeVoiceId( 'Leo' ) ).toBe( 'leo' );
	} );

	it( 'handles unknown or empty voices gracefully by defaulting to bella', () => {
		expect( normalizeVoiceId() ).toBe( 'bella' );
		expect( normalizeVoiceId( 'UnknownVoice' ) ).toBe( 'bella' );
	} );
} );

describe( 'generateSpeechBlob', () => {
	const originalWorker = global.Worker;

	beforeEach( () => {
		jest.clearAllMocks();
		window.sahajanandPostToSpeechSettings = {
			runtimeWasmInstalled: true,
			modelRepo: 'KittenML/kitten-tts-nano-0.8-fp32',
		};
	} );

	afterEach( () => {
		global.Worker = originalWorker;
		delete window.sahajanandPostToSpeechSettings;
		delete window.KittenTTSWeb;
	} );

	it( 'delegates audio conversion to the dedicated Web Worker when available', async () => {
		global.Worker = function FakeWorker() {};
		const expectedBlob = new Blob( [ 'wav-bytes' ], {
			type: 'audio/wav',
		} );
		mockGenerateSpeechInWorker.mockResolvedValue( expectedBlob );

		const onProgress = jest.fn();
		const result = await generateSpeechBlob(
			'Hello world',
			'Jasper',
			1.2,
			{ customOpt: true },
			onProgress
		);

		expect( result ).toBe( expectedBlob );
		expect( mockGenerateSpeechInWorker ).toHaveBeenCalledWith(
			'Hello world',
			'Jasper',
			1.2,
			expect.objectContaining( {
				customOpt: true,
				runtimeWasmInstalled: true,
				modelRepo: 'KittenML/kitten-tts-nano-0.8-fp32',
			} ),
			onProgress
		);
	} );

	it( 'propagates worker synthesis errors without falling back to the main thread', async () => {
		global.Worker = function FakeWorker() {};
		mockGenerateSpeechInWorker.mockRejectedValue(
			new Error( 'Synthesis failed in worker' )
		);

		await expect(
			generateSpeechBlob( 'Hello world', 'Bella', 1 )
		).rejects.toThrow( 'Synthesis failed in worker' );
	} );

	it( 'falls back to main-thread KittenTTSEngine when Worker is unavailable', async () => {
		global.Worker = undefined;
		const wavBytes = new Uint8Array( [ 82, 73, 70, 70 ] );
		const mockGenerate = jest.fn().mockResolvedValue( {
			wavData: () => wavBytes,
		} );
		window.KittenTTSWeb = {
			KittenTTS: {
				create: jest.fn().mockResolvedValue( {
					generate: mockGenerate,
					dispose: jest.fn().mockResolvedValue(),
				} ),
			},
		};

		const onProgress = jest.fn();
		const blob = await generateSpeechBlob(
			'Fallback test',
			'Luna',
			1.1,
			{},
			onProgress
		);

		expect( mockGenerateSpeechInWorker ).not.toHaveBeenCalled();
		expect( mockGenerate ).toHaveBeenCalledWith( 'Fallback test', {
			voice: 'luna',
			speed: 1.1,
		} );
		expect( blob ).toBeInstanceOf( Blob );
		expect( blob.type ).toBe( 'audio/wav' );
		expect( onProgress ).toHaveBeenCalledWith( 'Preparing speech model…' );
	} );
} );
