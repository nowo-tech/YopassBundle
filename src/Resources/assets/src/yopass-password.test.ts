import { describe, expect, it } from 'vitest';
import { hasSurroundingWhitespace, passwordCandidates, trimPassword } from './yopass-password';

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

    it('tries the password as typed first, then trimmed', () => {
        expect(passwordCandidates(' pw ')).toEqual([' pw ', 'pw']);
        expect(passwordCandidates('pw')).toEqual(['pw']);
        expect(passwordCandidates('﻿')).toEqual([]);
        expect(passwordCandidates('')).toEqual([]);
    });
});
