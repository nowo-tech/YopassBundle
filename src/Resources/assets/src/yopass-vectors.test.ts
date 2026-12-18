import _sodium from 'libsodium-wrappers-sumo';
import { describe, expect, it } from 'vitest';
import { decryptPayload } from './yopass-crypto';
import vectors from '../../../../tests/vectors/yopass-v1.json';

/**
 * Release gate (2.4.1): the shared vectors in tests/vectors/yopass-v1.json are the share format. The bundle's own
 * decryption must open every good vector. PHPUnit (`tests/Unit/Vectors/SharedVectorsTest.php`, ext-sodium) and native
 * clients read the same file.
 */
type Vector = {
    id: string;
    mode: 'key' | 'password';
    text: string;
    password?: string;
    keyFragment: string | null;
    keyHex: string;
    boxHex: string;
    envelope: string;
};

const file = vectors as unknown as { format: string; vectors: Vector[] };

describe('shared vectors tests/vectors/yopass-v1.json', () => {
    it('holds the five good vectors of envelope v1', () => {
        expect(file.format).toBe('yopass share envelope v1');
        expect(file.vectors.map((v) => v.id)).toEqual(['key-ascii', 'key-utf8', 'key-escapes', 'password-ascii', 'password-utf8']);
    });

    it.each(file.vectors.map((v) => [v.id, v] as const))('decrypts %s with the bundle code', async (_id, vector) => {
        const material = vector.mode === 'password' ? vector.password! : vector.keyFragment!;
        const payload = await decryptPayload(vector.envelope, material);

        expect(payload).toEqual({ kind: 'text', text: vector.text });

        const envelope = JSON.parse(vector.envelope) as { v: number; mode: string; box: string };
        await _sodium.ready;
        expect(envelope.v).toBe(1);
        expect(envelope.mode).toBe(vector.mode);
        expect(_sodium.to_hex(_sodium.from_base64(envelope.box, _sodium.base64_variants.ORIGINAL))).toBe(vector.boxHex);
    }, 30_000);
});
