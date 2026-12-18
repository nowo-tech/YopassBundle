import { describe, expect, it } from 'vitest';
import { hasSurroundingWhitespace, isPasswordTooShort, passwordCandidates, trimPassword } from './yopass-password';

describe('yopass-password', () => {
    it('removes exactly what String.prototype.trim() removes, for every BMP code point', () => {
        for (let code = 0; code <= 0xffff; code++) {
            if (code >= 0xd800 && code <= 0xdfff) {
                continue;
            }
            const c = String.fromCharCode(code);
            const value = `${c}a${c}`;

            expect(trimPassword(value)).toBe(value.trim());
            expect(hasSurroundingWhitespace(value)).toBe(value !== value.trim());
        }
    });

    it('pins the set: U+FEFF is white space, U+0085 is not', () => {
        expect(hasSurroundingWhitespace('﻿password')).toBe(true);
        expect(hasSurroundingWhitespace('password　')).toBe(true);
        expect(hasSurroundingWhitespace('\u0085password')).toBe(false);
        expect(hasSurroundingWhitespace('pass word')).toBe(false);
        expect(trimPassword('  pw ')).toBe('pw');
    });

    it('counts the minimum length in code points; 0 disables it (2.5.0)', () => {
        expect(isPasswordTooShort('1234567', 8)).toBe(true);
        expect(isPasswordTooShort('12345678', 8)).toBe(false);
        expect(isPasswordTooShort('\u{1F510}'.repeat(7), 8)).toBe(true);
        expect(isPasswordTooShort('\u{1F510}'.repeat(8), 8)).toBe(false);
        expect(isPasswordTooShort('', 0)).toBe(false);
        expect(isPasswordTooShort('a', -1)).toBe(false);
    });

    it('tries the password as typed first, then trimmed', () => {
        expect(passwordCandidates(' pw ')).toEqual([' pw ', 'pw']);
        expect(passwordCandidates('pw')).toEqual(['pw']);
        expect(passwordCandidates('﻿')).toEqual([]);
        expect(passwordCandidates('')).toEqual([]);
    });
});
