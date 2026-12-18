import { expect, test, type Page } from '@playwright/test';
import { createShare, DEMO_SECRET, openCreateDialog, waitForToolbar } from './helpers';

/**
 * 2.4.1 (Q-YC-16): password white space and retry on reveal.
 *
 * Before 2.4.1 the create page encrypted with the password exactly as typed while the reveal page trimmed it, so a
 * share created with a space-padded password could never be opened. The fixture below is such a share, as 2.4.0
 * wrote it (envelope v1, Argon2id13, password " demo pad 240 " with its spaces). It is a demo-only value.
 */
const PRE_FIX_PASSWORD = ' demo pad 240 '; // ggignore: demo-only fixture password, not a credential
const PRE_FIX_TEXT = 'Demo only: share created by 2.4.0 with a space-padded password';
const PRE_FIX_ENVELOPE = '{"v":1,"mode":"password","salt":"9uOQacdyj2GH0zYqSJtqcw==","box":"j/kWHDE1fL+gYPuX0yh4eOgnS0io7HrlhBxLvfnSqX++Bbq4kuEHgipDBGpuazaciQzUhJUNO2wj14kzM6vDMaKAPSbD3SHQiERFQqfu7UAYT4y557DJmi9JnOLCOYwmJ9NBAw7YV7nFYOxHOTAxLk2cTFfDa91vK72HRl+Vxg=="}';

/**
 * Creates a password-mode share in the dialog and returns its short link (password mode puts no key in the link).
 * With `storedEnvelope`, the posted ciphertext is replaced by that envelope (to store a share as an older version
 * wrote it); the password typed in the dialog then only has to pass the create page's checks.
 */
async function createPasswordShare(page: Page, text: string, password: string, storedEnvelope?: string): Promise<string> {
  await page.goto('/tools/yopass');
  await waitForToolbar(page);

  if (storedEnvelope !== undefined) {
    await page.evaluate((envelope) => {
      const original = window.fetch.bind(window);
      window.fetch = (input: RequestInfo | URL, init?: RequestInit) => {
        if (init?.body instanceof FormData) {
          for (const name of Array.from(init.body.keys())) {
            if (name.endsWith('[ciphertext]')) {
              init.body.set(name, envelope);
            }
          }
        }

        return original(input, init);
      };
    }, storedEnvelope);
  }

  await openCreateDialog(page);
  const dialog = page.locator('dialog#nowo-yopass-create-dialog');
  await dialog.locator('textarea').first().fill(text);
  await dialog.locator('#yopass-encryption-password').check();
  await dialog.locator('#yopass-custom-password').fill(password);
  await dialog.locator('button[data-nowo-yopass-create-target="submit"]').click();
  const shortLink = dialog.locator('#yopass-create-result-short');
  await expect(shortLink).toHaveValue(/\/share\//, { timeout: 30_000 });
  const url = new URL(await shortLink.inputValue());
  await Promise.all([page.waitForEvent('load'), dialog.locator('[data-testid="yopass-create-done"]').click()]);

  return url.pathname;
}

/** Counts the consume POSTs (each one spends a read). */
function countReads(page: Page): () => number {
  let reads = 0;
  page.on('request', (request) => {
    if (request.method() === 'POST' && /\/consume$/.test(new URL(request.url()).pathname)) {
      reads++;
    }
  });

  return () => reads;
}

async function typePasswordAndReveal(page: Page, password: string): Promise<void> {
  await page.locator('[data-nowo-share-reveal-target="password"]').fill(password);
  await page.locator('[data-nowo-share-reveal-target="revealButton"]').click();
}

test.describe('2.4.1 password white space and retry on reveal', () => {
  test('the create page refuses a password with surrounding white space, with an inline error', async ({ page }) => {
    await page.goto('/tools/yopass');
    await waitForToolbar(page);
    await openCreateDialog(page);
    const dialog = page.locator('dialog#nowo-yopass-create-dialog');
    await dialog.locator('textarea').first().fill('Demo only: never created');
    await dialog.locator('#yopass-encryption-password').check();
    const field = dialog.locator('#yopass-custom-password');
    await field.fill(' demo-padded ');
    await dialog.locator('button[data-nowo-yopass-create-target="submit"]').click();

    const error = dialog.locator('[data-nowo-yopass-create-target="error"]');
    await expect(error).toBeVisible();
    await expect(error).toHaveText(/space/i);
    await expect(field).toHaveAttribute('aria-invalid', 'true');
    await expect(field).toBeFocused();
    await expect(dialog.locator('[data-testid="yopass-create-result"]')).toBeHidden();
  });

  test('a space-padded password share created before the fix is revealable', async ({ page }) => {
    const path = await createPasswordShare(page, 'ignored: the stored envelope replaces it', 'demo-placeholder-pw', PRE_FIX_ENVELOPE);
    const reads = countReads(page);

    await page.goto(path);
    await typePasswordAndReveal(page, PRE_FIX_PASSWORD);

    await expect(page.locator('[data-nowo-share-reveal-target="output"]')).toHaveText(PRE_FIX_TEXT, { timeout: 30_000 });
    expect(reads()).toBe(1);
  });

  test('a retry after a wrong password spends no second read', async ({ page }) => {
    const text = 'Demo only: retry without a second read';
    const path = await createPasswordShare(page, text, 'demo-right-pw');
    const reads = countReads(page);

    await page.goto(path);
    await typePasswordAndReveal(page, 'demo-wrong-pw');
    await expect(page.locator('[data-nowo-share-reveal-target="error"]')).toBeVisible({ timeout: 30_000 });
    expect(reads()).toBe(1);

    await typePasswordAndReveal(page, 'demo-right-pw');
    await expect(page.locator('[data-nowo-share-reveal-target="output"]')).toHaveText(text, { timeout: 30_000 });
    expect(reads()).toBe(1);
    // The ciphertext was never written to browser storage.
    expect(await page.evaluate(() => JSON.stringify({ ...sessionStorage, ...localStorage }))).not.toContain('"box"');
  });

  test('a double click on Reveal sends exactly one consume (ZMO-L2)', async ({ page }) => {
    const link = await createShare(page);
    const [path, fragment] = link.split('#');
    const key = new URLSearchParams(fragment).get('decrypt_key') ?? '';
    const reads = countReads(page);

    // The short link (no key in it): the key is typed, then Reveal is double-clicked.
    await page.goto(path);
    await page.locator('[data-nowo-share-reveal-target="key"]').fill(key);
    await page.locator('[data-nowo-share-reveal-target="revealButton"]').dblclick();

    await expect(page.locator('[data-nowo-share-reveal-target="output"]')).toHaveText(DEMO_SECRET, { timeout: 30_000 });
    await expect(page.locator('[data-nowo-share-reveal-target="error"]')).toBeHidden();
    expect(reads()).toBe(1);
  });
});
