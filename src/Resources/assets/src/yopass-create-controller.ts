import { Controller } from '@hotwired/stimulus';
import { setHidden, isHidden, syncHidden } from './visibility';
import {
    countSecretCharactersForSubmit,
    encryptPayload,
    isSecretWithinCharacterLimit,
    readFileAsPayload,
    type YopassPayload,
} from './yopass-crypto';
import { hasSurroundingWhitespace, isPasswordTooShort } from './yopass-password';
import { PENDING_KEY_STORAGE, storePendingShareKey } from './yopass-share-keys';
import { reloadPage } from './yopass-navigation';
import { clearShareLinks, copyToClipboard, renderShareLinks, type ShareLinkTargets } from './yopass-share-links';
import type { ShareUrlKeyMode } from './yopass-share-url';

/** Cancelable event dispatched (bubbling) when the create dialog closes after a successful create; detail `{id}`. */
export const CREATED_EVENT = 'nowo-yopass-create:created';

type CreatedResponse = { id: string; public_path: string };

/**
 * Encrypts share content in the browser, then either submits the Symfony form (page mode: POST + redirect to the
 * created page) or, in dialog mode (`async`), posts it with `fetch` (same origin, same CSRF token) and renders the
 * links in the dialog. In dialog mode the key / password only lives in the result fields of the dialog (never
 * sessionStorage, never sent to the server) and every close of the dialog wipes the form, the result fields and the key.
 */
export default class extends Controller {
    static targets = [
        'form',
        'ciphertext',
        'payloadKind',
        'textPanel',
        'filePanel',
        'secret',
        'secretCounter',
        'secretLimitHelp',
        'fileInput',
        'encryptionAuto',
        'encryptionPassword',
        'customPasswordPanel',
        'customPassword',
        'error',
        'submit',
        'result',
        'rememberNotice',
        'resultOneClickLink',
        'resultShortLink',
        'resultKey',
        'resultKeyRow',
        'passwordNote',
    ];

    static values = {
        fileEnabled: { type: Boolean, default: false },
        maxFileBytes: { type: Number, default: 0 },
        maxSecretChars: { type: Number, default: 512 * 1024 },
        minPasswordLength: { type: Number, default: 0 },
        counterFormat: { type: String, default: '%count% / %limit%' },
        counterClass: { type: String, default: '' },
        counterLimitClass: { type: String, default: '' },
        tabClass: { type: String, default: '' },
        tabActiveClass: { type: String, default: '' },
        errors: { type: Object, default: {} },
        async: { type: Boolean, default: false },
        allowEmbedInUrl: { type: Boolean, default: false },
        showRememberNotice: { type: Boolean, default: true },
    };

    declare readonly formTarget: HTMLFormElement;
    declare readonly ciphertextTarget: HTMLInputElement;
    declare readonly payloadKindTarget: HTMLInputElement;
    declare readonly textPanelTarget: HTMLElement;
    declare readonly filePanelTarget: HTMLElement;
    declare readonly secretTarget: HTMLTextAreaElement;
    declare readonly secretCounterTarget: HTMLElement;
    declare readonly secretLimitHelpTarget: HTMLElement;
    declare readonly fileInputTarget: HTMLInputElement;
    declare readonly encryptionAutoTarget: HTMLInputElement;
    declare readonly encryptionPasswordTarget: HTMLInputElement;
    declare readonly customPasswordPanelTarget: HTMLElement;
    declare readonly customPasswordTarget: HTMLInputElement;
    declare readonly errorTarget: HTMLElement;
    declare readonly submitTarget: HTMLButtonElement;
    declare readonly fileEnabledValue: boolean;
    declare readonly maxFileBytesValue: number;
    declare readonly maxSecretCharsValue: number;
    declare readonly minPasswordLengthValue: number;
    declare readonly counterFormatValue: string;
    declare readonly counterClassValue: string;
    declare readonly counterLimitClassValue: string;
    declare readonly tabClassValue: string;
    declare readonly tabActiveClassValue: string;
    declare readonly errorsValue: Record<string, string>;
    declare readonly hasTextPanelTarget: boolean;
    declare readonly hasFilePanelTarget: boolean;
    declare readonly hasSecretTarget: boolean;
    declare readonly hasSecretCounterTarget: boolean;
    declare readonly hasSecretLimitHelpTarget: boolean;
    declare readonly hasCustomPasswordPanelTarget: boolean;
    declare readonly hasErrorTarget: boolean;
    declare readonly hasSubmitTarget: boolean;
    declare readonly hasEncryptionPasswordTarget: boolean;
    declare readonly hasFileInputTarget: boolean;
    declare readonly asyncValue: boolean;
    declare readonly allowEmbedInUrlValue: boolean;
    declare readonly showRememberNoticeValue: boolean;
    declare readonly resultTarget: HTMLElement;
    declare readonly rememberNoticeTarget: HTMLElement;
    declare readonly resultOneClickLinkTarget: HTMLInputElement;
    declare readonly resultShortLinkTarget: HTMLInputElement;
    declare readonly resultKeyTarget: HTMLInputElement;
    declare readonly resultKeyRowTarget: HTMLElement;
    declare readonly passwordNoteTarget: HTMLElement;
    declare readonly hasRememberNoticeTarget: boolean;
    declare readonly hasResultOneClickLinkTarget: boolean;
    declare readonly hasCustomPasswordTarget: boolean;

    /** Id of the share created while the dialog was open (triggers the list refresh on close). */
    private createdId: string | null = null;

    /**
     * Generation of the current create request: every close / disconnect increments it, so a response (or an
     * encryption) that finishes after the dialog was closed is recognised as stale and writes nothing (ET-L1).
     */
    private requestToken = 0;

    /** Abort handle of the create request in flight (dialog mode). */
    private inFlight: AbortController | null = null;

    private dialog: HTMLDialogElement | null = null;

    private readonly onDialogClose = (): void => {
        this.wipe();
    };

    private readonly onSecretInput = (): void => {
        this.syncSecretCounter();
    };

    /** 2.4.1 (ZMO-I3): editing the custom password clears its error flag (the message stays until the next submit). */
    private readonly onCustomPasswordInput = (): void => {
        this.unflagCustomPassword();
    };

    connect(): void {
        syncHidden(this.element as HTMLElement, this.identifier);
        this.syncKeyMode();
        this.secretTarget.addEventListener('input', this.onSecretInput);
        this.secretTarget.addEventListener('paste', this.onSecretInput);
        if (this.hasCustomPasswordTarget) {
            this.customPasswordTarget.addEventListener('input', this.onCustomPasswordInput);
        }
        this.syncSecretCounter();

        if (this.asyncValue) {
            // Dialog mode: the controller wraps the <dialog> (footer buttons in scope); older markup sits inside it.
            this.dialog = this.element.closest('dialog') ?? this.element.querySelector('dialog');
            // Native close (Done, close button, Escape, backdrop) and the UiKit overlay event, when used.
            this.dialog?.addEventListener('close', this.onDialogClose);
            this.dialog?.addEventListener('nowo:overlay-close', this.onDialogClose);
        }
    }

    disconnect(): void {
        this.secretTarget.removeEventListener('input', this.onSecretInput);
        this.secretTarget.removeEventListener('paste', this.onSecretInput);
        if (this.hasCustomPasswordTarget) {
            this.customPasswordTarget.removeEventListener('input', this.onCustomPasswordInput);
        }

        if (this.dialog) {
            this.dialog.removeEventListener('close', this.onDialogClose);
            this.dialog.removeEventListener('nowo:overlay-close', this.onDialogClose);
            this.dialog = null;
        }

        if (this.asyncValue) {
            this.cancelInFlight();
            this.clearSecrets();
        }
    }

    switchTab(event: Event): void {
        // UiKit `tabs` items are links (href="#"): never navigate.
        event.preventDefault();
        const button = event.currentTarget as HTMLElement;
        const tab = button.dataset.yopassTab ?? 'text';

        if (tab === 'file' && !this.fileEnabledValue) {
            return;
        }

        this.element.querySelectorAll<HTMLElement>('[data-yopass-tab]').forEach((tabButton) => {
            const active = (tabButton.dataset.yopassTab ?? 'text') === tab;
            tabButton.setAttribute('aria-selected', active ? 'true' : 'false');
            tabButton.removeAttribute('aria-current');
            const className = active ? this.tabActiveClassValue : this.tabClassValue;
            if (className !== '') {
                tabButton.className = className;
            }
        });

        if (this.hasTextPanelTarget) {
            setHidden(this.textPanelTarget, tab !== 'text');
        }

        if (this.hasFilePanelTarget) {
            setHidden(this.filePanelTarget, tab !== 'file');
        }

        this.syncSecretCounter();
    }

    syncKeyMode(): void {
        const passwordMode = this.isPasswordMode();

        if (this.hasCustomPasswordPanelTarget) {
            setHidden(this.customPasswordPanelTarget, !passwordMode);
        }
    }

    syncSecretCounter(): void {
        if (!this.hasSecretCounterTarget || !this.hasSecretTarget || !this.isTextTabActive()) {
            return;
        }

        const count = countSecretCharactersForSubmit(this.secretTarget.value);
        const atLimit = count >= this.maxSecretCharsValue;
        const overLimit = count > this.maxSecretCharsValue;

        this.secretCounterTarget.textContent = this.formatCounterLabel(count);
        // Theme slot classes (muted / form_error) from the template; data-limit-reached is the styling hook.
        const counterClass = atLimit ? this.counterLimitClassValue : this.counterClassValue;
        if (counterClass !== '') {
            this.secretCounterTarget.className = counterClass;
        }
        this.secretCounterTarget.toggleAttribute('data-limit-reached', atLimit);

        if (this.hasSecretLimitHelpTarget) {
            setHidden(this.secretLimitHelpTarget, !atLimit);
        }

        if (this.hasSubmitTarget) {
            this.submitTarget.disabled = overLimit;
        }
    }

    async submit(event: Event): Promise<void> {
        event.preventDefault();
        this.hideError();

        if (this.isTextTabActive() && !this.isSecretWithinLimit()) {
            this.showError('SECRET_TOO_LARGE');

            return;
        }

        this.submitTarget.disabled = true;
        const token = ++this.requestToken;

        try {
            const payload = await this.buildPayload();
            const passwordMode = this.isPasswordMode();
            const password = passwordMode ? this.customPasswordTarget.value : undefined;

            if (passwordMode && !password) {
                throw new Error('PASSWORD_REQUIRED');
            }

            // 2.4.1: the reveal page used to trim what the recipient types, so a password with surrounding white space
            // could never open its share. Refuse it here (the password is used exactly as typed, never trimmed).
            if (passwordMode && hasSurroundingWhitespace(password!)) {
                this.flagCustomPassword();

                throw new Error('PASSWORD_WHITESPACE');
            }

            // 2.5.0 (Q-YC-15): sharing.min_password_length, counted in Unicode code points (as native clients do).
            if (passwordMode && isPasswordTooShort(password!, this.minPasswordLengthValue)) {
                this.flagCustomPassword();

                throw new Error('PASSWORD_TOO_SHORT');
            }

            const encrypted = await encryptPayload(payload, {
                generateKey: !passwordMode,
                password,
            });

            const keyMaterial = passwordMode ? password! : (encrypted.decryptionKey ?? '');

            if (keyMaterial === '') {
                throw new Error('CREATE_FAILED');
            }

            if (token !== this.requestToken) {
                // The dialog was closed while encrypting: send nothing, keep nothing.
                return;
            }

            this.ciphertextTarget.value = encrypted.ciphertext;
            this.payloadKindTarget.value = payload.kind;

            if (this.asyncValue) {
                await this.submitAsync(keyMaterial, passwordMode ? 'password' : 'key', token);

                return;
            }

            storePendingShareKey(passwordMode ? 'password' : 'key', keyMaterial);

            this.formTarget.submit();
        } catch (error) {
            if (token !== this.requestToken) {
                // Closed meanwhile (aborted request or stale failure): the dialog was already wiped.
                return;
            }

            // Only the bundle's own error codes are shown; raw library messages map to CREATE_FAILED.
            const message = error instanceof Error
                ? (/^[A-Z][A-Z_]*$/.test(error.message) ? error.message : 'CREATE_FAILED')
                : 'UNKNOWN';
            this.showError(message);

            if (this.isTextTabActive() && !this.isSecretWithinLimit()) {
                this.submitTarget.disabled = true;
            } else {
                this.submitTarget.disabled = false;
            }
        }
    }

    /** Done button of the dialog result: closes the dialog (the native close event wipes everything). */
    done(): void {
        if (this.dialog?.open) {
            this.dialog.close();
        }
    }

    /** The result fields form is read-only: never submit it (Enter in a field). */
    preventSubmit(event: Event): void {
        event.preventDefault();
    }

    copyOneClickLink(): void {
        if (this.hasResultOneClickLinkTarget) {
            copyToClipboard(this.resultOneClickLinkTarget.value);
        }
    }

    copyShortLink(): void {
        copyToClipboard(this.resultShortLinkTarget.value);
    }

    copyKey(): void {
        copyToClipboard(this.resultKeyTarget.value);
    }

    /**
     * Dialog mode: posts the form (ciphertext + CSRF token only; the browser-only controls have no name) with fetch and
     * renders the links. The response never carries plaintext or key material; the key stays in this controller.
     */
    private async submitAsync(keyMaterial: string, mode: ShareUrlKeyMode, token: number): Promise<void> {
        const body = new FormData(this.formTarget);
        // The ciphertext is in the request body now; do not keep it in the DOM.
        this.ciphertextTarget.value = '';

        const controller = new AbortController();
        this.inFlight = controller;

        let response: Response;
        let data: unknown;
        try {
            response = await fetch(this.formTarget.action, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                mode: 'same-origin',
                redirect: 'error',
                cache: 'no-store',
                signal: controller.signal,
            });
            data = await response.json().catch(() => null);
        } catch {
            throw new Error('CREATE_FAILED');
        } finally {
            if (this.inFlight === controller) {
                this.inFlight = null;
            }
        }

        if (token !== this.requestToken) {
            // ET-L1: the dialog was closed while the request was in flight. Write nothing and drop the key; the close
            // already refreshed the list (the share may exist on the server).
            return;
        }

        if (response.status !== 201 || !isCreatedResponse(data)) {
            const code = (data as { error?: unknown } | null)?.error;
            throw new Error(typeof code === 'string' && /^[A-Z][A-Z_]*$/.test(code) ? code : 'CREATE_FAILED');
        }

        this.createdId = data.id;
        this.showResult(data.public_path, keyMaterial, mode);
    }

    private showResult(publicPath: string, keyMaterial: string, mode: ShareUrlKeyMode): void {
        // The plaintext is no longer needed once the share exists.
        this.secretTarget.value = '';
        if (this.hasFileInputTarget) {
            this.fileInputTarget.value = '';
        }

        const targets = this.resultLinkTargets();
        renderShareLinks(targets, {
            publicPath,
            keyMaterial,
            mode,
            allowEmbedInUrl: this.allowEmbedInUrlValue,
            showRememberNotice: this.showRememberNoticeValue,
        });

        if (mode === 'password') {
            // The creator chose the password: it is not repeated here (the recipient gets it by another channel).
            targets.key.value = '';
            this.customPasswordTarget.value = '';
        }

        setHidden(this.resultKeyRowTarget, mode === 'password');
        setHidden(this.passwordNoteTarget, mode !== 'password');
        setHidden(this.formTarget, true);
        setHidden(this.resultTarget, false);
        this.syncFooter(true);
    }

    /** Dialog footer (UiKit 2.29 anatomy): Cancel + Create while editing, Done once the links are shown. */
    private syncFooter(showResult: boolean): void {
        this.element.querySelectorAll<HTMLElement>(`[data-${this.identifier}-target="cancel"]`).forEach((el) => setHidden(el, showResult));
        this.element.querySelectorAll<HTMLElement>(`[data-${this.identifier}-target="done"]`).forEach((el) => setHidden(el, !showResult));
        if (this.hasSubmitTarget && this.submitTarget.closest('footer') !== null) {
            setHidden(this.submitTarget, showResult);
        }
    }

    /**
     * Wipes everything secret on every dialog close: inputs, hidden ciphertext, result fields, the in-memory key and any
     * sessionStorage leftover, then restores the empty form. After a create, dispatches the cancelable
     * `nowo-yopass-create:created` event and reloads the page unless a listener prevented it. A close while a create
     * request is in flight aborts it, invalidates its response and refreshes too (`detail.id` is then null: the share
     * may or may not exist).
     */
    private wipe(): void {
        const interrupted = this.cancelInFlight();
        this.clearSecrets();
        this.hideError();
        setHidden(this.formTarget, false);
        setHidden(this.resultTarget, true);
        this.submitTarget.disabled = false;
        this.syncFooter(false);

        this.syncKeyMode();
        this.syncSecretCounter();

        const createdId = this.createdId;
        this.createdId = null;

        if (createdId !== null || interrupted) {
            const event = new CustomEvent<{ id: string | null }>(CREATED_EVENT, { bubbles: true, cancelable: true, detail: { id: createdId } });

            if (this.element.dispatchEvent(event)) {
                reloadPage();
            }
        }
    }

    /**
     * Invalidates the current create request (stale responses write nothing) and aborts its fetch.
     *
     * @returns true when a request was in flight
     */
    private cancelInFlight(): boolean {
        const inFlight = this.inFlight;
        this.requestToken++;
        this.inFlight = null;
        inFlight?.abort();

        return inFlight !== null;
    }

    private clearSecrets(): void {
        this.formTarget.reset();
        this.secretTarget.value = '';

        if (this.hasCustomPasswordTarget) {
            this.customPasswordTarget.value = '';
        }

        this.ciphertextTarget.value = '';

        if (this.hasFileInputTarget) {
            this.fileInputTarget.value = '';
        }

        clearShareLinks(this.resultLinkTargets());

        try {
            sessionStorage.removeItem(PENDING_KEY_STORAGE);
        } catch {
            // Storage unavailable: nothing was written there either.
        }
    }

    /** Result fields of the dialog (always rendered by `_create_form.html.twig` in async mode). */
    private resultLinkTargets(): ShareLinkTargets {
        return {
            shortLink: this.resultShortLinkTarget,
            key: this.resultKeyTarget,
            oneClickLink: this.hasResultOneClickLinkTarget ? this.resultOneClickLinkTarget : null,
            rememberNotice: this.hasRememberNoticeTarget ? this.rememberNoticeTarget : null,
        };
    }

    private async buildPayload(): Promise<YopassPayload> {
        const activeFile = this.fileEnabledValue
            && this.hasFilePanelTarget
            && !isHidden(this.filePanelTarget);

        if (activeFile) {
            const file = this.fileInputTarget.files?.[0];

            if (!file) {
                throw new Error('FILE_REQUIRED');
            }

            return readFileAsPayload(file, this.maxFileBytesValue);
        }

        const text = this.secretTarget.value.trim();

        if (!text) {
            throw new Error('SECRET_REQUIRED');
        }

        if (!isSecretWithinCharacterLimit(text, this.maxSecretCharsValue)) {
            throw new Error('SECRET_TOO_LARGE');
        }

        return { kind: 'text', text };
    }

    private isPasswordMode(): boolean {
        return this.hasEncryptionPasswordTarget && this.encryptionPasswordTarget.checked;
    }

    private isTextTabActive(): boolean {
        return !this.fileEnabledValue
            || !this.hasFilePanelTarget
            || isHidden(this.filePanelTarget);
    }

    private isSecretWithinLimit(): boolean {
        return isSecretWithinCharacterLimit(this.secretTarget.value.trim(), this.maxSecretCharsValue);
    }

    private formatCounterLabel(count: number): string {
        const template = this.normalizeCounterTemplate(this.counterFormatValue || '__COUNT__ / __LIMIT__');

        return template
            .replaceAll('__COUNT__', String(count))
            .replaceAll('__LIMIT__', String(this.maxSecretCharsValue))
            .replaceAll('@@COUNT@@', String(count))
            .replaceAll('@@LIMIT@@', String(this.maxSecretCharsValue))
            .replaceAll('%count%', String(count))
            .replaceAll('%limit%', String(this.maxSecretCharsValue));
    }

    private normalizeCounterTemplate(template: string): string {
        return this.decodeHtmlEntities(template)
            .replaceAll('&#x40;&#x40;COUNT&#x40;&#x40;', '@@COUNT@@')
            .replaceAll('&#x40;&#x40;LIMIT&#x40;&#x40;', '@@LIMIT@@')
            .replaceAll('&#64;&#64;COUNT&#64;&#64;', '@@COUNT@@')
            .replaceAll('&#64;&#64;LIMIT&#64;&#64;', '@@LIMIT@@');
    }

    /**
     * Decode a limited set of HTML entities without using innerHTML (REQ-UX-001).
     *
     * @param value Possibly entity-encoded counter template from Twig attributes.
     * @returns Decoded plain text safe for display templates.
     */
    private decodeHtmlEntities(value: string): string {
        if (!value.includes('&')) {
            return value;
        }

        const doc = new DOMParser().parseFromString(`<body>${value}</body>`, 'text/html');

        return doc.body.textContent ?? value;
    }

    private showError(code: string): void {
        if (!this.hasErrorTarget) {
            return;
        }

        this.errorTarget.textContent = this.errorsValue[code] ?? code;
        setHidden(this.errorTarget, false);
    }

    private hideError(): void {
        if (this.hasErrorTarget) {
            setHidden(this.errorTarget, true);
        }

        this.unflagCustomPassword();
    }

    private unflagCustomPassword(): void {
        if (!this.hasCustomPasswordTarget) {
            return;
        }

        this.customPasswordTarget.removeAttribute('aria-invalid');

        if (this.hasErrorTarget && this.errorTarget.id !== ''
            && this.customPasswordTarget.getAttribute('aria-describedby') === this.errorTarget.id) {
            this.customPasswordTarget.removeAttribute('aria-describedby');
        }
    }

    /** Marks the custom password field as the field in error and moves the focus to it (the message is the error target). */
    private flagCustomPassword(): void {
        if (!this.hasCustomPasswordTarget) {
            return;
        }

        this.customPasswordTarget.setAttribute('aria-invalid', 'true');

        if (this.hasErrorTarget && this.errorTarget.id !== '') {
            this.customPasswordTarget.setAttribute('aria-describedby', this.errorTarget.id);
        }

        this.customPasswordTarget.focus();
    }
}

/** 201 body of the JSON create endpoint: an id and a same-origin absolute path (never a URL to another origin). */
function isCreatedResponse(data: unknown): data is CreatedResponse {
    if (typeof data !== 'object' || data === null) {
        return false;
    }

    const { id, public_path: publicPath } = data as Record<string, unknown>;

    return typeof id === 'string'
        && /^[A-Za-z0-9-]{1,64}$/.test(id)
        && typeof publicPath === 'string'
        && isSafeSameOriginPath(publicPath);
}

/**
 * Same-origin absolute path only (kept consistent with UiKit's check): leading `/`, no `//`, no backslash, no tab /
 * control / whitespace characters, no encoded dot or backslash (`%2e`, `%5c`) and no `.` / `..` segments.
 */
export function isSafeSameOriginPath(path: string): boolean {
    if (!path.startsWith('/') || path.includes('//') || path.includes('\\')) {
        return false;
    }

    // eslint-disable-next-line no-control-regex
    if (/[\u0000-\u0020\u007f]/.test(path) || /%(2e|5c)/i.test(path)) {
        return false;
    }

    return path.split('/').every((segment) => segment !== '.' && segment !== '..');
}
