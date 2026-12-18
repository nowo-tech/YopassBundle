import { expect, test, type APIRequestContext } from '@playwright/test';
import { randomUUID } from 'node:crypto';
import sodium from 'libsodium-wrappers-sumo';

/**
 * 2.5.0 client API (SC-003): a share created through the API by a client that encrypts locally (envelope v1,
 * docs/PAYLOAD.md) opens on the bundle's reveal page, in key and in password mode; plus the main refusals.
 * Demo tokens: YOPASS_DEMO_API_TOKEN (.env.example), demo values only.
 */
const TOKEN = process.env.YOPASS_DEMO_API_TOKEN || 'demo-device-token-local-only';
const API = '/api/yopass/v1';

function auth(token: string = TOKEN, extra: Record<string, string> = {}): Record<string, string> {
  return { Authorization: `Bearer ${token}`, ...extra };
}

function plaintext(text: string): Uint8Array {
  return sodium.from_string(JSON.stringify({ kind: 'text', text }));
}

function seal(message: Uint8Array, key: Uint8Array): string {
  const nonce = sodium.randombytes_buf(sodium.crypto_secretbox_NONCEBYTES);
  const sealed = sodium.crypto_secretbox_easy(message, nonce, key);
  const box = new Uint8Array(nonce.length + sealed.length);
  box.set(nonce);
  box.set(sealed, nonce.length);

  return sodium.to_base64(box, sodium.base64_variants.ORIGINAL);
}

function keyEnvelope(text: string): { envelope: string; key: string } {
  const key = sodium.randombytes_buf(sodium.crypto_secretbox_KEYBYTES);

  return {
    envelope: JSON.stringify({ v: 1, mode: 'key', box: seal(plaintext(text), key) }),
    key: sodium.to_base64(key, sodium.base64_variants.URLSAFE_NO_PADDING),
  };
}

function passwordEnvelope(text: string, password: string): string {
  const salt = sodium.randombytes_buf(sodium.crypto_pwhash_SALTBYTES);
  const key = sodium.crypto_pwhash(32, password, salt, 2, 67108864, sodium.crypto_pwhash_ALG_ARGON2ID13);

  return JSON.stringify({ v: 1, mode: 'password', salt: sodium.to_base64(salt, sodium.base64_variants.ORIGINAL), box: seal(plaintext(text), key) });
}

/** Shares this file created: deleted afterwards, so the other specs see the demo as they left it. */
const created: string[] = [];

async function create(request: APIRequestContext, payload: string): Promise<Record<string, any>> {
  const response = await request.post(`${API}/shares`, {
    headers: auth(TOKEN, { 'Idempotency-Key': randomUUID() }),
    data: { payload, expiry: '1h', max_reads: 1 },
  });
  expect(response.status(), await response.text()).toBe(201);
  expect(response.headers()['cache-control']).toContain('no-store');

  const row = await response.json();
  created.push(row.id);

  return row;
}

test.beforeAll(async () => {
  await sodium.ready;
});

test.afterAll(async ({ playwright }, testInfo) => {
  const request = await playwright.request.newContext({ baseURL: testInfo.project.use.baseURL });
  for (const id of created) {
    await request.delete(`${API}/shares/${id}`, { headers: auth() });
  }
  await request.dispose();
});

test.describe('2.5.0 client API', () => {
  test('options describe the token and the create choices', async ({ request }) => {
    const options = await (await request.get(`${API}/options`, { headers: auth() })).json();
    expect(options.api_version).toBe(1);
    expect(options.scopes).toEqual({ read: true, write: true });
    expect(options.modes).toContain('key');
    expect(options.envelope_version).toBe(1);
    expect(options.server_logout).toBe(true);
  });

  test('key mode: an API share opens on the reveal page with the key in the fragment', async ({ page, request }) => {
    const text = `Demo only: client API key mode ${randomUUID()}`;
    const { envelope, key } = keyEnvelope(text);
    const row = await create(request, envelope);
    expect(row.state).toBe('active');
    expect(row.public_path).toBe(`/share/${row.id}`);
    expect(row.actions.delete).toBe(true);

    await page.goto(`${new URL(row.url).pathname}#decrypt_key=${key}`);
    await expect(page.locator('[data-nowo-share-reveal-target="output"]')).toHaveText(text, { timeout: 30_000 });

    const after = await (await request.get(`${API}/shares/${row.id}`, { headers: auth() })).json();
    expect(after.state).toBe('consumed');
    expect(after.reads_left).toBe(0);
  });

  test('password mode: the recipient types the password on the reveal page', async ({ page, request }) => {
    const text = `Demo only: client API password mode ${randomUUID()}`;
    const password = 'demo-api-password'; // ggignore: demo-only value
    const row = await create(request, passwordEnvelope(text, password));
    expect(row.url).not.toContain('#');

    await page.goto(new URL(row.url).pathname);
    await page.locator('[data-nowo-share-reveal-target="password"]').fill(password);
    await page.locator('[data-nowo-share-reveal-target="revealButton"]').click();
    await expect(page.locator('[data-nowo-share-reveal-target="output"]')).toHaveText(text, { timeout: 30_000 });
  });

  test('a created share can be listed, extended, revoked and deleted', async ({ request }) => {
    const row = await create(request, keyEnvelope('Demo only: lifecycle').envelope);
    const list = await (await request.get(`${API}/shares`, { headers: auth() })).json();
    expect(list.items.map((item: { id: string }) => item.id)).toContain(row.id);

    const extended = await request.post(`${API}/shares/${row.id}/extend`, { headers: auth(), data: { max_reads: 3 } });
    expect((await extended.json()).max_reads).toBe(3);
    const revoked = await request.post(`${API}/shares/${row.id}/revoke`, { headers: auth(), data: {} });
    expect((await revoked.json()).state).toBe('revoked');
    expect((await request.delete(`${API}/shares/${row.id}`, { headers: auth() })).status()).toBe(204);
    expect((await request.get(`${API}/shares/${row.id}`, { headers: auth() })).status()).toBe(404);
  });

  test('refusals: no token, read-only token, forbidden member, bad envelope, unknown route', async ({ request }) => {
    const none = await request.get(`${API}/options`);
    expect(none.status()).toBe(401);
    expect(none.headers()['www-authenticate']).toContain('Bearer');

    const readOnly = await request.post(`${API}/shares`, {
      headers: auth(`${TOKEN}:ro`, { 'Idempotency-Key': randomUUID() }),
      data: { payload: keyEnvelope('x').envelope },
    });
    expect(readOnly.status()).toBe(403);
    expect((await readOnly.json()).error).toBe('insufficient_scope');

    const forbidden = await request.post(`${API}/shares`, {
      headers: auth(TOKEN, { 'Idempotency-Key': randomUUID() }),
      data: { payload: keyEnvelope('x').envelope, secret: 'Demo only: never stored' },
    });
    expect(forbidden.status()).toBe(422);
    expect(await forbidden.json()).toMatchObject({ ok: false, error: 'forbidden_field', field: 'secret' });

    const invalid = await request.post(`${API}/shares`, {
      headers: auth(TOKEN, { 'Idempotency-Key': randomUUID() }),
      data: { payload: '{"v":1,"mode":"key","box":"AAAA"}' },
    });
    expect((await invalid.json()).error).toBe('invalid_payload');

    const noKey = await request.post(`${API}/shares`, { headers: auth(), data: { payload: keyEnvelope('x').envelope } });
    expect((await noKey.json()).error).toBe('idempotency_key_required');

    const unknown = await request.get(`${API}/nothing`, { headers: auth() });
    expect(unknown.status()).toBe(404);
    expect((await unknown.json()).error).toBe('not_found');
    const method = await request.put(`${API}/options`, { headers: auth() });
    expect(method.status()).toBe(405);
  });

  test('logout revokes only the presented token', async ({ request }) => {
    const temporary = `${TOKEN}:tmp-${randomUUID().slice(0, 8)}`;
    expect((await request.get(`${API}/options`, { headers: auth(temporary) })).status()).toBe(200);
    expect((await request.post(`${API}/logout`, { headers: auth(temporary) })).status()).toBe(204);
    expect((await request.get(`${API}/options`, { headers: auth(temporary) })).status()).toBe(401);
    expect((await request.get(`${API}/options`, { headers: auth() })).status()).toBe(200);
    expect((await request.post(`${API}/logout`, { headers: auth('not-a-token') })).status()).toBe(204);
  });
});
