import { Controller } from '@hotwired/stimulus';
import { setHidden, syncHidden } from './visibility';
import { decryptPayload, payloadToDisplayAsync, type YopassPayload } from './yopass-crypto';
import { passwordCandidates } from './yopass-password';
import { loadShareKey, storeShareKey } from './yopass-share-keys';
import {
    readShareKeyFromUrl,
    stripShareKeyFromUrl,
    type ShareUrlKeyMode,
} from './yopass-share-url';

/** One consume: the ciphertext of the spent read, or the error code to show. */
type ConsumeOutcome =
    | { ciphertext: string; error?: undefined; dropped?: undefined }
    | { ciphertext?: undefined; error: string; dropped?: undefined }
    | { ciphertext?: undefined; error?: undefined; dropped: true };

/**
 * Fetches ciphertext and decrypts locally (E2E — key never sent to server).
 */
export default class extends Controller {
    static targets = [
        'output',
        'error',
        'passwordPanel',
        'password',
        'passwordFromLinkHint',
        'keyPanel',
        'key',
        'keyFromLinkHint',
        'downloadLink',
        'revealButton',
    ];

    static values = {
        consumeUrl: String,
        shareId: { type: String, default: '' },
        mode: { type: String, default: 'key' },
        autoReveal: { type: Boolean, default: true },
        errors: { type: Object, default: {} },
    };

    declare readonly outputTarget: HTMLElement;
    declare readonly errorTarget: HTMLElement;
    declare readonly passwordPanelTarget: HTMLElement;
    declare readonly passwordTarget: HTMLInputElement;
    declare readonly passwordFromLinkHintTarget: HTMLElement;
    declare readonly keyPanelTarget: HTMLElement;
    declare readonly keyTarget: HTMLInputElement;
    declare readonly keyFromLinkHintTarget: HTMLElement;
    declare readonly downloadLinkTarget: HTMLAnchorElement;
    declare readonly revealButtonTarget: HTMLButtonElement;
    declare readonly consumeUrlValue: string;
    declare readonly shareIdValue: string;
    declare readonly modeValue: string;
    declare readonly autoRevealValue: boolean;
    declare readonly errorsValue: Record<string, string>;
    declare readonly hasOutputTarget: boolean;
    declare readonly hasErrorTarget: boolean;
    declare readonly hasPasswordPanelTarget: boolean;
    declare readonly hasPasswordFromLinkHintTarget: boolean;
    declare readonly hasKeyPanelTarget: boolean;
    declare readonly hasKeyFromLinkHintTarget: boolean;
    declare readonly hasDownloadLinkTarget: boolean;
    declare readonly hasRevealButtonTarget: boolean;
    declare readonly hasPasswordTarget: boolean;
    declare readonly hasKeyTarget: boolean;

    private capturedKeyMaterial = '';

    /**
     * 2.4.1: the ciphertext of the read this page already spent, kept **in memory only** (never in the DOM or in
     * browser storage) so that a mistyped password or key can be retried without spending another read. Cleared after
     * a successful reveal, when the controller disconnects and when the page is hidden for navigation (`pagehide`,
     * which also covers the back/forward cache).
     */
    private consumedCiphertext: string | null = null;

    /**
     * 2.4.1 (ZMO-L2): the consume request in flight, shared by every reveal that starts while it runs (auto-reveal plus
     * a click, a double submit), so one page never spends two reads at once.
     */
    private consumeInFlight: Promise<ConsumeOutcome> | null = null;

    /** The reveal in flight: a second call while it runs joins it instead of starting another one. */
    private revealInFlight: Promise<void> | null = null;

    /** The secret is on screen: a late refusal (another tab spent the last read meanwhile) must not hide it. */
    private revealed = false;

    /**
     * 2.4.2 (v-I1): bumped on `pagehide` and on disconnect. A consume answer that arrives after either belongs to a page
     * that is gone: it is dropped (its ciphertext is never stored or shown).
     */
    private generation = 0;

    private readonly forgetCiphertext = (): void => {
        this.consumedCiphertext = null;
        this.generation++;
    };

    connect(): void {
        syncHidden(this.element as HTMLElement, this.identifier);
        this.captureKeyMaterialFromUrl();
        window.addEventListener('pagehide', this.forgetCiphertext);

        if (this.modeValue === 'password') {
            this.applyPasswordFromUrl();
        } else {
            this.syncKeyPanel();
        }

        if (this.autoRevealValue && this.keyMaterialCandidates().length > 0) {
            void this.reveal();
        }
    }

    disconnect(): void {
        window.removeEventListener('pagehide', this.forgetCiphertext);
        this.forgetCiphertext();
    }

    reveal(): Promise<void> {
        if (this.revealed) {
            return Promise.resolve();
        }

        if (this.revealInFlight === null) {
            this.setRevealBusy(true);
            this.revealInFlight = this.revealOnce().finally(() => {
                this.revealInFlight = null;
                this.setRevealBusy(false);
            });
        }

        return this.revealInFlight;
    }

    private async revealOnce(): Promise<void> {
        this.hideError();

        const candidates = this.keyMaterialCandidates();

        if (candidates.length === 0) {
            this.showError(this.modeValue === 'password' ? 'PASSWORD_REQUIRED' : 'KEY_REQUIRED');

            return;
        }

        let ciphertext = this.consumedCiphertext;

        if (ciphertext === null) {
            const outcome = await this.consumeOnce();

            if (outcome.dropped === true) {
                return;
            }

            if (outcome.ciphertext === undefined) {
                this.showError(outcome.error);

                return;
            }

            ciphertext = outcome.ciphertext;
        }

        const payload = await this.decryptWithAny(ciphertext, candidates);

        if (payload === null) {
            // Wrong key or password: the read is spent, keep its ciphertext so the person can try again for free.
            this.showError('INVALID_KEY');

            return;
        }

        let display: Awaited<ReturnType<typeof payloadToDisplayAsync>>;
        try {
            display = await payloadToDisplayAsync(payload);
        } catch {
            // Decrypted but not displayable: not a wrong key. The ciphertext stays in memory, a retry spends no read.
            this.showError('LOAD_FAILED');

            return;
        }

        this.forgetCiphertext();
        this.revealed = true;

        if (display.type === 'text') {
            if (this.hasOutputTarget) {
                this.outputTarget.textContent = display.text;
                setHidden(this.outputTarget, false);
            }

            if (this.hasDownloadLinkTarget) {
                setHidden(this.downloadLinkTarget, true);
            }
        } else {
            if (this.hasOutputTarget) {
                setHidden(this.outputTarget, true);
            }

            if (this.hasDownloadLinkTarget) {
                this.downloadLinkTarget.href = URL.createObjectURL(display.blob);
                this.downloadLinkTarget.download = display.filename;
                this.downloadLinkTarget.textContent = display.filename;
                setHidden(this.downloadLinkTarget, false);
            }
        }

        this.hideRevealControls();
    }

    /** The consume in flight, or a new one: concurrent callers share one request (one read). */
    private consumeOnce(): Promise<ConsumeOutcome> {
        this.consumeInFlight ??= this.consume().finally(() => {
            this.consumeInFlight = null;
        });

        return this.consumeInFlight;
    }

    /**
     * Spends one read; keeps its ciphertext in memory for retries. A network failure, a 5xx or an unreadable answer is
     * `LOAD_FAILED` (never `INVALID_KEY`: nothing was decrypted, so retyping the password would not help); a refusal
     * keeps the server's status (`consumed`, `expired`, `revoked`, `conflict`, …).
     */
    private async consume(): Promise<ConsumeOutcome> {
        const generation = this.generation;
        let response: Response;
        let data: { status?: unknown; ciphertext?: unknown } | null;
        try {
            response = await fetch(this.consumeUrlValue, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            data = await response.json().catch(() => null) as { status?: unknown; ciphertext?: unknown } | null;
        } catch {
            return generation !== this.generation ? { dropped: true } : { error: 'LOAD_FAILED' };
        }

        if (generation !== this.generation) {
            // The page was hidden or the controller disconnected while the request ran.
            return { dropped: true };
        }

        const status = typeof data?.status === 'string' ? data.status : '';

        if (response.ok && status === 'ok' && typeof data?.ciphertext === 'string' && data.ciphertext !== '') {
            this.consumedCiphertext = data.ciphertext;

            return { ciphertext: data.ciphertext };
        }

        // A conflict (409, or 503 when configured) carries its own status; any other 5xx is a load failure.
        if (status === '' || (response.status >= 500 && !status.startsWith('conflict'))) {
            return { error: 'LOAD_FAILED' };
        }

        return { error: status };
    }

    private setRevealBusy(busy: boolean): void {
        if (!this.hasRevealButtonTarget) {
            return;
        }

        this.revealButtonTarget.disabled = busy;

        if (busy) {
            this.revealButtonTarget.setAttribute('aria-busy', 'true');
        } else {
            this.revealButtonTarget.removeAttribute('aria-busy');
        }
    }

    /** The first candidate that opens the ciphertext, or null when none does. */
    private async decryptWithAny(ciphertext: string, candidates: string[]): Promise<YopassPayload | null> {
        for (const candidate of candidates) {
            try {
                return await decryptPayload(ciphertext, candidate);
            } catch {
                // Try the next candidate.
            }
        }

        return null;
    }

    private getUrlKeyMode(): ShareUrlKeyMode {
        return this.modeValue === 'password' ? 'password' : 'key';
    }

    private captureKeyMaterialFromUrl(): void {
        const urlMaterial = readShareKeyFromUrl(this.getUrlKeyMode());

        if (urlMaterial === '') {
            return;
        }

        this.capturedKeyMaterial = urlMaterial;

        if (this.shareIdValue !== '') {
            storeShareKey(this.shareIdValue, this.getUrlKeyMode(), urlMaterial);
        }

        stripShareKeyFromUrl(this.getUrlKeyMode());
    }

    private applyPasswordFromUrl(): void {
        const urlMaterial = this.capturedKeyMaterial;

        if (urlMaterial === '' || !this.hasPasswordTarget) {
            return;
        }

        this.passwordTarget.value = urlMaterial;

        if (this.hasPasswordPanelTarget) {
            setHidden(this.passwordPanelTarget, true);
        }

        if (this.hasPasswordFromLinkHintTarget) {
            setHidden(this.passwordFromLinkHintTarget, false);
        }
    }

    private syncKeyPanel(): void {
        const embeddedKey = this.resolveEmbeddedKeyMaterial();

        if (embeddedKey !== '') {
            if (this.hasKeyTarget) {
                this.keyTarget.value = embeddedKey;
            }

            if (this.hasKeyPanelTarget) {
                setHidden(this.keyPanelTarget, true);
            }

            if (this.hasKeyFromLinkHintTarget) {
                setHidden(this.keyFromLinkHintTarget, false);
            }

            return;
        }

        if (this.hasKeyPanelTarget) {
            setHidden(this.keyPanelTarget, false);
        }

        if (this.hasKeyFromLinkHintTarget) {
            setHidden(this.keyFromLinkHintTarget, true);
        }
    }

    private resolveEmbeddedKeyMaterial(): string {
        const urlMaterial = readShareKeyFromUrl(this.getUrlKeyMode());

        if (urlMaterial !== '') {
            return urlMaterial;
        }

        if (this.capturedKeyMaterial !== '') {
            return this.capturedKeyMaterial;
        }

        if (this.shareIdValue !== '') {
            return loadShareKey(this.shareIdValue)?.material ?? '';
        }

        return '';
    }

    /**
     * What to try, in order. Password mode: the password exactly as typed, then trimmed (2.4.1: shares created before
     * 2.4.1 with surrounding white space are encrypted with the untrimmed password). Key mode: the trimmed key.
     */
    private keyMaterialCandidates(): string[] {
        const embeddedKey = this.resolveEmbeddedKeyMaterial();

        if (this.modeValue === 'password') {
            const typed = embeddedKey !== '' ? embeddedKey : (this.hasPasswordTarget ? this.passwordTarget.value : '');

            return passwordCandidates(typed);
        }

        const key = (embeddedKey !== '' ? embeddedKey : (this.hasKeyTarget ? this.keyTarget.value : '')).trim();

        return key === '' ? [] : [key];
    }

    private showError(status: string): void {
        if (this.revealed) {
            // The secret is already on screen (ZMO-L2): a late answer never replaces it with an error.
            return;
        }

        if (this.hasErrorTarget) {
            this.errorTarget.textContent = this.errorsValue[status] ?? status;
            setHidden(this.errorTarget, false);
        }

        if (this.hasOutputTarget) {
            setHidden(this.outputTarget, true);
        }
    }

    private hideError(): void {
        if (this.hasErrorTarget) {
            setHidden(this.errorTarget, true);
        }
    }

    private hideRevealControls(): void {
        if (this.hasRevealButtonTarget) {
            setHidden(this.revealButtonTarget, true);
        }

        if (this.hasPasswordPanelTarget) {
            setHidden(this.passwordPanelTarget, true);
        }

        if (this.hasKeyPanelTarget) {
            setHidden(this.keyPanelTarget, true);
        }
    }
}
