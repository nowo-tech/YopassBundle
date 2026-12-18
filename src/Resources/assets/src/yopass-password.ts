/**
 * Password white-space rules (2.4.1).
 *
 * Before 2.4.1 the create page encrypted with the password exactly as typed while the reveal page decrypted with
 * `value.trim()`: a password with surrounding white space could never open its share. The create page now refuses
 * such a password, and the reveal page tries what the recipient typed first and the trimmed value second, so shares
 * created before the fix stay revealable.
 *
 * The white-space set is pinned to exactly what ECMAScript `String.prototype.trim()` removes (WhiteSpace and
 * LineTerminator): U+0009–U+000D, U+0020, U+00A0, U+1680, U+2000–U+200A, U+2028, U+2029, U+202F, U+205F, U+3000 and
 * U+FEFF. It includes U+FEFF and excludes U+0085. Native clients use the same set.
 */
const WHITESPACE = '\\u0009-\\u000D\\u0020\\u00A0\\u1680\\u2000-\\u200A\\u2028\\u2029\\u202F\\u205F\\u3000\\uFEFF';

const LEADING = new RegExp(`^[${WHITESPACE}]+`);
const TRAILING = new RegExp(`[${WHITESPACE}]+$`);

/** Removes the pinned white space from both ends (same result as `String.prototype.trim()`). */
export function trimPassword(password: string): string {
    return password.replace(LEADING, '').replace(TRAILING, '');
}

/** Whether the password starts or ends with a character of the pinned white-space set. */
export function hasSurroundingWhitespace(password: string): boolean {
    return LEADING.test(password) || TRAILING.test(password);
}

/**
 * The passwords to try on reveal, in order: exactly as typed, then trimmed when that differs. Empty when the input is
 * only white space.
 */
export function passwordCandidates(typed: string): string[] {
    const trimmed = trimPassword(typed);

    if (trimmed === '') {
        return [];
    }

    return trimmed === typed ? [typed] : [typed, trimmed];
}

/**
 * Whether the password is shorter than the minimum (2.5.0, `sharing.min_password_length`, Q-YC-15), counted in Unicode
 * code points. A minimum of 0 or less disables the check.
 */
export function isPasswordTooShort(password: string, minLength: number): boolean {
    return minLength > 0 && Array.from(password).length < minLength;
}
