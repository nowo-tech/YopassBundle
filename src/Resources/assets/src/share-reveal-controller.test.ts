// @vitest-environment happy-dom
import { Application } from '@hotwired/stimulus';
import { afterEach, beforeEach, describe, expect, it, onTestFinished, vi } from 'vitest';
import ShareRevealController from './share-reveal-controller';
import { decryptPayload, encryptPayload, readFileAsPayload } from './yopass-crypto';
import { loadShareKey, storeShareKey } from './yopass-share-keys';

// Real crypto by default; password-mode tests override decryptPayload once.
vi.mock('./yopass-crypto', async (importOriginal) => {
    const actual = await importOriginal<typeof import('./yopass-crypto')>();

    return { ...actual, decryptPayload: vi.fn(actual.decryptPayload) };
});

const ERRORS = JSON.stringify({
    KEY_REQUIRED: 'Enter the key.',
    PASSWORD_REQUIRED: 'Enter the password.',
    INVALID_KEY: 'Wrong key.',
    not_found: 'Share not found.',
    LOAD_FAILED: 'Could not load the secret.',
});

let app: Application | null = null;
let fetchMock: ReturnType<typeof vi.fn>;

type Options = {
    mode?: 'key' | 'password';
    shareId?: string;
    autoReveal?: boolean;
    optionalTargets?: boolean;
};

function markup(options: Options = {}): string {
    const optional = options.optionalTargets === false
        ? ''
        : `
            <div data-reveal-target="error" hidden></div>
            <pre data-reveal-target="output" hidden></pre>
            <a data-reveal-target="downloadLink" hidden></a>
            <div data-reveal-target="passwordPanel"></div>
            <div data-reveal-target="passwordFromLinkHint" hidden></div>
            <div data-reveal-target="keyPanel" hidden></div>
            <div data-reveal-target="keyFromLinkHint"></div>
            <button data-reveal-target="revealButton" data-action="reveal#reveal">Reveal</button>`;

    return `
        <div data-controller="reveal"
             data-reveal-consume-url-value="/s/share-1/consume"
             data-reveal-share-id-value="${options.shareId ?? 'share-1'}"
             data-reveal-mode-value="${options.mode ?? 'key'}"
             data-reveal-auto-reveal-value="${options.autoReveal === false ? 'false' : 'true'}"
             data-reveal-errors-value='${ERRORS}'>
            ${optional}
            <input data-reveal-target="password">
            <input data-reveal-target="key">
        </div>`;
}

async function mount(options: Options = {}): Promise<ShareRevealController> {
    document.body.innerHTML = markup(options);
    app = new Application(document.documentElement);
    await app.start();
    app.register('reveal', ShareRevealController);
    await new Promise((resolve) => setTimeout(resolve, 0));

    return app.getControllerForElementAndIdentifier(
        document.querySelector('[data-controller="reveal"]')!,
        'reveal',
    ) as ShareRevealController;
}

function target<T extends HTMLElement = HTMLElement>(name: string): T {
    return document.querySelector(`[data-reveal-target="${name}"]`) as T;
}

function visible(name: string): boolean {
    return !target(name).hidden;
}

function respondWith(body: unknown, status = 200): void {
    fetchMock.mockResolvedValueOnce({ ok: status >= 200 && status < 300, status, json: () => Promise.resolve(body) });
}

async function encryptText(text: string): Promise<{ ciphertext: string; key: string }> {
    const result = await encryptPayload({ kind: 'text', text }, { generateKey: true });

    return { ciphertext: result.ciphertext, key: result.decryptionKey! };
}

describe('share-reveal-controller', () => {
    beforeEach(() => {
        sessionStorage.clear();
        window.history.replaceState(null, '', '/s/share-1');
        fetchMock = vi.fn();
        vi.stubGlobal('fetch', fetchMock);
    });

    afterEach(() => {
        app?.stop();
        app = null;
        document.body.innerHTML = '';
        vi.unstubAllGlobals();
    });

    it('auto-reveals with the key from the link, decrypting locally', async () => {
        const { ciphertext, key } = await encryptText('the secret text');
        window.history.replaceState(null, '', `/s/share-1?decrypt_key=${encodeURIComponent(key)}`);
        respondWith({ status: 'ok', ciphertext });

        await mount();
        await vi.waitFor(() => expect(visible('output')).toBe(true));

        expect(target('output').textContent).toBe('the secret text');
        // Key never leaves the browser: only a bare POST to the consume URL.
        expect(fetchMock).toHaveBeenCalledWith('/s/share-1/consume', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        expect(JSON.stringify(fetchMock.mock.calls)).not.toContain(key);
        expect(window.location.search).toBe('');
        expect(loadShareKey('share-1')).toEqual({ mode: 'key', material: key });
        expect(target<HTMLInputElement>('key').value).toBe(key);
        expect(visible('keyPanel')).toBe(false);
        expect(visible('keyFromLinkHint')).toBe(true);
        expect(visible('revealButton')).toBe(false);
        expect(visible('passwordPanel')).toBe(false);
        expect(visible('downloadLink')).toBe(false);
    });

    it('auto-reveals with the key from a #decrypt_key= fragment link and clears the fragment', async () => {
        const { ciphertext, key } = await encryptText('fragment secret');
        window.history.replaceState(null, '', `/s/share-1#decrypt_key=${encodeURIComponent(key)}`);
        respondWith({ status: 'ok', ciphertext });

        await mount();
        await vi.waitFor(() => expect(visible('output')).toBe(true));

        expect(target('output').textContent).toBe('fragment secret');
        expect(JSON.stringify(fetchMock.mock.calls)).not.toContain(key);
        expect(window.location.hash).toBe('');
        expect(window.location.search).toBe('');
    });

    it('uses a key stored in sessionStorage for the share', async () => {
        const { ciphertext, key } = await encryptText('stored');
        storeShareKey('share-1', 'key', key);
        respondWith({ status: 'ok', ciphertext });

        await mount();
        await vi.waitFor(() => expect(target('output').textContent).toBe('stored'));
    });

    it('shows the key panel and waits for manual input when no key is embedded', async () => {
        const { ciphertext, key } = await encryptText('manual');

        await mount();

        expect(fetchMock).not.toHaveBeenCalled();
        expect(visible('keyPanel')).toBe(true);
        expect(visible('keyFromLinkHint')).toBe(false);

        target('revealButton').click();
        await vi.waitFor(() => expect(visible('error')).toBe(true));
        expect(target('error').textContent).toBe('Enter the key.');
        expect(fetchMock).not.toHaveBeenCalled();

        target<HTMLInputElement>('key').value = `  ${key}  `;
        respondWith({ status: 'ok', ciphertext });
        target('revealButton').click();
        await vi.waitFor(() => expect(target('output').textContent).toBe('manual'));
        expect(visible('error')).toBe(false);
    });

    it('does not auto-reveal when disabled', async () => {
        storeShareKey('share-1', 'key', 'REDACTED-TEST-KEY');

        await mount({ autoReveal: false });

        expect(fetchMock).not.toHaveBeenCalled();
        expect(visible('keyPanel')).toBe(false);
    });

    it('shows the server status when the share cannot be consumed', async () => {
        storeShareKey('share-1', 'key', 'REDACTED-TEST-KEY');
        respondWith({ status: 'not_found' });

        await mount();
        await vi.waitFor(() => expect(visible('error')).toBe(true));

        expect(target('error').textContent).toBe('Share not found.');
        expect(visible('output')).toBe(false);
        expect(visible('revealButton')).toBe(true);
    });

    it('shows the raw status when ok but no ciphertext and no translation', async () => {
        storeShareKey('share-1', 'key', 'REDACTED-TEST-KEY');
        respondWith({ status: 'ok' });

        await mount();
        await vi.waitFor(() => expect(target('error').textContent).toBe('ok'));
    });

    it('reports INVALID_KEY for a wrong key or network failure', async () => {
        const { ciphertext } = await encryptText('x');
        const other = await encryptText('y');
        storeShareKey('share-1', 'key', other.key);
        respondWith({ status: 'ok', ciphertext });

        await mount();
        await vi.waitFor(() => expect(target('error').textContent).toBe('Wrong key.'));
        expect(target('output').textContent).toBe('');

        // 2.4.1: a retry decrypts the ciphertext of the read already spent; no second consume.
        target('revealButton').click();
        await vi.waitFor(() => expect(visible('error')).toBe(true));
        expect(target('error').textContent).toBe('Wrong key.');
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('reports LOAD_FAILED (not a wrong key) on a network failure and consumes again on the next try', async () => {
        const { ciphertext, key } = await encryptText('after offline');
        storeShareKey('share-1', 'key', key);
        fetchMock.mockRejectedValueOnce(new Error('offline'));

        await mount();
        await vi.waitFor(() => expect(target('error').textContent).toBe('Could not load the secret.'));
        expect(target<HTMLButtonElement>('revealButton').disabled).toBe(false);

        respondWith({ status: 'ok', ciphertext });
        target('revealButton').click();
        await vi.waitFor(() => expect(target('output').textContent).toBe('after offline'));
        expect(fetchMock).toHaveBeenCalledTimes(2);
    });

    it.each([
        ['a 500 with an HTML body', 500, null],
        ['a 502 with a JSON body', 502, { status: 'error' }],
        ['a 200 that is not JSON', 200, null],
    ])('reports LOAD_FAILED for %s', async (_label, status, body) => {
        const { key } = await encryptText('x');
        storeShareKey('share-1', 'key', key);
        fetchMock.mockResolvedValueOnce({
            ok: status < 300,
            status,
            json: () => (body === null ? Promise.reject(new SyntaxError('not JSON')) : Promise.resolve(body)),
        });

        await mount();
        await vi.waitFor(() => expect(target('error').textContent).toBe('Could not load the secret.'));
    });

    it('keeps the server status for a refusal and for a configured 503 conflict', async () => {
        const { key } = await encryptText('x');
        storeShareKey('share-1', 'key', key);
        respondWith({ status: 'conflict', code: 'CONFLICT_001' }, 503);

        await mount();
        await vi.waitFor(() => expect(target('error').textContent).toBe('conflict'));

        respondWith({ status: 'not_found' }, 410);
        target('revealButton').click();
        await vi.waitFor(() => expect(target('error').textContent).toBe('Share not found.'));
    });

    it('reports LOAD_FAILED when the decrypted payload cannot be displayed, and retries without a second read', async () => {
        const { key } = await encryptText('x');
        storeShareKey('share-1', 'key', key);
        vi.mocked(decryptPayload).mockResolvedValueOnce({ kind: 'file' } as never);
        respondWith({ status: 'ok', ciphertext: 'envelope' });

        await mount();
        await vi.waitFor(() => expect(target('error').textContent).toBe('Could not load the secret.'));

        vi.mocked(decryptPayload).mockResolvedValueOnce({ kind: 'text', text: 'shown' });
        target('revealButton').click();
        await vi.waitFor(() => expect(target('output').textContent).toBe('shown'));
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('auto-reveal plus a click and a double submit spend one read (ZMO-L2)', async () => {
        const { ciphertext, key } = await encryptText('once');
        storeShareKey('share-1', 'key', key);
        let release: (value: unknown) => void = () => undefined;
        fetchMock.mockReturnValueOnce(new Promise((resolve) => {
            release = resolve;
        }));

        await mount();
        const button = target<HTMLButtonElement>('revealButton');
        expect(button.disabled).toBe(true);
        expect(button.getAttribute('aria-busy')).toBe('true');
        button.click();
        button.click();

        release({ ok: true, status: 200, json: () => Promise.resolve({ status: 'ok', ciphertext }) });
        await vi.waitFor(() => expect(target('output').textContent).toBe('once'));
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('two programmatic reveals at once share one consume', async () => {
        const { ciphertext, key } = await encryptText('shared');
        const controller = await mount({ autoReveal: false });
        storeShareKey('share-1', 'key', key);
        respondWith({ status: 'ok', ciphertext });

        await Promise.all([controller.reveal(), controller.reveal()]);

        expect(target('output').textContent).toBe('shared');
        expect(fetchMock).toHaveBeenCalledTimes(1);
        await controller.reveal();
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('drops a consume answer that arrives after pagehide (v-I1)', async () => {
        const { ciphertext, key } = await encryptText('late');
        storeShareKey('share-1', 'key', key);
        let release: (value: unknown) => void = () => undefined;
        fetchMock.mockReturnValueOnce(new Promise((resolve) => {
            release = resolve;
        }));

        await mount();
        window.dispatchEvent(new Event('pagehide'));
        release({ ok: true, status: 200, json: () => Promise.resolve({ status: 'ok', ciphertext }) });
        await vi.waitFor(() => expect(target<HTMLButtonElement>('revealButton').disabled).toBe(false));

        expect(visible('output')).toBe(false);
        expect(visible('error')).toBe(false);
        // Nothing was kept: a new reveal asks the server again.
        respondWith({ status: 'consumed' }, 410);
        target('revealButton').click();
        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
    });

    it('drops a consume answer that arrives after disconnect (v-I1)', async () => {
        const { ciphertext, key } = await encryptText('gone');
        storeShareKey('share-1', 'key', key);
        let release: (value: unknown) => void = () => undefined;
        fetchMock.mockReturnValueOnce(new Promise((resolve) => {
            release = resolve;
        }));

        const controller = await mount();
        const pending = controller.reveal();
        const output = target('output');
        app?.stop();
        app = null;
        release({ ok: false, status: 0, json: () => Promise.reject(new Error('aborted')) });
        await pending;

        expect(output.hidden).toBe(true);
        expect(output.textContent).toBe('');
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('a late refusal never hides a secret already on screen', async () => {
        const { ciphertext, key } = await encryptText('kept');
        storeShareKey('share-1', 'key', key);
        respondWith({ status: 'ok', ciphertext });
        const controller = await mount();
        await vi.waitFor(() => expect(target('output').textContent).toBe('kept'));

        // A stray handler (another controller instance, an extension) answers a refusal afterwards.
        (controller as unknown as { showError(status: string): void }).showError('consumed');
        expect(visible('output')).toBe(true);
        expect(visible('error')).toBe(false);
    });

    it('offers decrypted files as a download link', async () => {
        const createObjectURL = vi.fn(() => 'blob:test-url');
        const originalCreateObjectURL = URL.createObjectURL;
        URL.createObjectURL = createObjectURL;
        onTestFinished(() => {
            URL.createObjectURL = originalCreateObjectURL;
        });
        const file = new File(['file body'], 'note.txt', { type: 'text/plain' });
        const encrypted = await encryptPayload(await readFileAsPayload(file), { generateKey: true });
        storeShareKey('share-1', 'key', encrypted.decryptionKey!);
        respondWith({ status: 'ok', ciphertext: encrypted.ciphertext });

        await mount();
        await vi.waitFor(() => expect(visible('downloadLink')).toBe(true));

        const link = target<HTMLAnchorElement>('downloadLink');
        expect(link.getAttribute('href')).toBe('blob:test-url');
        expect(link.download).toBe('note.txt');
        expect(link.textContent).toBe('note.txt');
        expect(visible('output')).toBe(false);
        const blob = (createObjectURL.mock.calls[0] as unknown as [Blob])[0];
        await expect(blob.text()).resolves.toBe('file body');
    });

    describe('password mode', () => {
        it('prefills the password from the link and hides the password panel', async () => {
            vi.mocked(decryptPayload).mockResolvedValueOnce({ kind: 'text', text: 'pw secret' });
            window.history.replaceState(null, '', '/s/share-1?decrypt_key=REDACTED-TEST-PASSWORD');
            respondWith({ status: 'ok', ciphertext: 'envelope' });

            await mount({ mode: 'password' });
            await vi.waitFor(() => expect(target('output').textContent).toBe('pw secret'));

            expect(decryptPayload).toHaveBeenLastCalledWith('envelope', 'REDACTED-TEST-PASSWORD');
            expect(target<HTMLInputElement>('password').value).toBe('REDACTED-TEST-PASSWORD');
            expect(visible('passwordPanel')).toBe(false);
            expect(visible('passwordFromLinkHint')).toBe(true);
            expect(loadShareKey('share-1')).toEqual({ mode: 'password', material: 'REDACTED-TEST-PASSWORD' });
            expect(window.location.search).toBe('');
        });

        it('asks for the password when none is provided', async () => {
            await mount({ mode: 'password' });

            expect(visible('passwordPanel')).toBe(true);
            target('revealButton').click();
            await vi.waitFor(() => expect(target('error').textContent).toBe('Enter the password.'));

            // 2.4.1: as typed first, then trimmed.
            vi.mocked(decryptPayload).mockRejectedValueOnce(new Error('INVALID_KEY'));
            vi.mocked(decryptPayload).mockResolvedValueOnce({ kind: 'text', text: 'typed' });
            target<HTMLInputElement>('password').value = ' typed-pass ';
            respondWith({ status: 'ok', ciphertext: 'envelope' });
            target('revealButton').click();
            await vi.waitFor(() => expect(target('output').textContent).toBe('typed'));
            expect(vi.mocked(decryptPayload).mock.calls.slice(-2)).toEqual([['envelope', ' typed-pass '], ['envelope', 'typed-pass']]);
        });

        async function passwordShare(text: string, password: string): Promise<string> {
            const result = await encryptPayload({ kind: 'text', text }, { generateKey: false, password });

            return result.ciphertext;
        }

        function typePassword(value: string): void {
            target<HTMLInputElement>('password').value = value;
            target('revealButton').click();
        }

        it('reveals a share created before 2.4.1 with a space-padded password (typed exactly)', async () => {
            respondWith({ status: 'ok', ciphertext: await passwordShare('padded secret', ' pad pw ') });
            await mount({ mode: 'password' });

            typePassword(' pad pw ');
            await vi.waitFor(() => expect(target('output').textContent).toBe('padded secret'));
            expect(fetchMock).toHaveBeenCalledTimes(1);
        }, 30_000);

        it('reveals with the trimmed password when the recipient adds stray spaces', async () => {
            respondWith({ status: 'ok', ciphertext: await passwordShare('plain secret', 'plain-pw') });
            await mount({ mode: 'password' });

            typePassword('\uFEFF plain-pw \n');
            await vi.waitFor(() => expect(target('output').textContent).toBe('plain secret'));
        }, 30_000);

        it('retries a wrong password without spending a second read', async () => {
            respondWith({ status: 'ok', ciphertext: await passwordShare('one read only', 'right-pw') });
            await mount({ mode: 'password' });

            typePassword('wrong-pw');
            await vi.waitFor(() => expect(target('error').textContent).toBe('Wrong key.'));
            expect(visible('output')).toBe(false);

            typePassword('right-pw');
            await vi.waitFor(() => expect(target('output').textContent).toBe('one read only'));
            expect(fetchMock).toHaveBeenCalledTimes(1);
            // Nothing of the ciphertext lands in the DOM or in browser storage.
            expect(document.body.innerHTML).not.toContain('"box"');
            expect(JSON.stringify({ ...sessionStorage })).not.toContain('"box"');
        }, 30_000);

        it('forgets the consumed ciphertext when the page is hidden and when it disconnects', async () => {
            respondWith({ status: 'ok', ciphertext: await passwordShare('gone', 'right-pw') });
            await mount({ mode: 'password' });

            typePassword('wrong-pw');
            await vi.waitFor(() => expect(target('error').textContent).toBe('Wrong key.'));

            window.dispatchEvent(new Event('pagehide'));
            respondWith({ status: 'consumed' });
            typePassword('right-pw');
            await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
            await vi.waitFor(() => expect(target('error').textContent).toBe('consumed'));

            app?.stop();
            app = null;
        }, 30_000);
    });

    it('does not persist link material when no share id is configured', async () => {
        window.history.replaceState(null, '', '/s/x?decrypt_key=REDACTED-TEST-KEY');
        respondWith({ status: 'gone' });

        await mount({ shareId: '' });
        await vi.waitFor(() => expect(target('error').textContent).toBe('gone'));

        expect(sessionStorage.length).toBe(0);
        expect(window.location.search).toBe('');
    });

    it('works without optional targets', async () => {
        const { ciphertext, key } = await encryptText('bare');
        storeShareKey('share-1', 'key', key);
        respondWith({ status: 'ok', ciphertext });
        const controller = await mount({ optionalTargets: false });
        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(1));
        // Revealed once: later calls change nothing and spend nothing (ZMO-L2).
        await expect(controller.reveal()).resolves.toBeUndefined();
        expect(fetchMock).toHaveBeenCalledTimes(1);
        app?.stop();

        const file = new File(['f'], 'f.bin');
        const encrypted = await encryptPayload(await readFileAsPayload(file), { generateKey: true });
        storeShareKey('share-1', 'key', encrypted.decryptionKey!);
        respondWith({ status: 'ok', ciphertext: encrypted.ciphertext });
        const fileController = await mount({ optionalTargets: false });
        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
        await expect(fileController.reveal()).resolves.toBeUndefined();
        app?.stop();

        respondWith({ status: 'nope' });
        const refused = await mount({ optionalTargets: false });
        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));

        sessionStorage.clear();
        target<HTMLInputElement>('key').value = '';
        await expect(refused.reveal()).resolves.toBeUndefined();
        expect(fetchMock).toHaveBeenCalledTimes(3);
    });
});
