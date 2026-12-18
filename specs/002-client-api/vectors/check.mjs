// Cross-check: the bundle's own JS library (libsodium-wrappers-sumo 0.8.4) opens every PHP vector and re-encrypts it
// byte for byte with the same nonce, using the same calls as src/Resources/assets/src/yopass-crypto.ts.
import fs from 'node:fs';
import _sodium from 'libsodium-wrappers-sumo';
await _sodium.ready; const s = _sodium;
const data = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
let ok = 0;
for (const v of data.vectors) {
  const env = JSON.parse(v.envelope);
  const plaintext = JSON.stringify({ kind: 'text', text: v.text });
  if (plaintext !== v.plaintextJson) throw new Error(v.id + ': JSON.stringify differs');
  const key = v.mode === 'password'
    ? s.crypto_pwhash(s.crypto_secretbox_KEYBYTES, v.password, s.from_base64(env.salt, s.base64_variants.ORIGINAL), s.crypto_pwhash_OPSLIMIT_INTERACTIVE, s.crypto_pwhash_MEMLIMIT_INTERACTIVE, s.crypto_pwhash_ALG_DEFAULT)
    : s.from_base64(v.keyFragment, s.base64_variants.URLSAFE_NO_PADDING);
  if (s.to_hex(key) !== (v.derivedKeyHex ?? v.keyHex)) throw new Error(v.id + ': key differs');
  const dec = s.from_base64(env.box, s.base64_variants.ORIGINAL);
  const nonce = dec.slice(0, s.crypto_secretbox_NONCEBYTES);
  const opened = s.to_string(s.crypto_secretbox_open_easy(dec.slice(s.crypto_secretbox_NONCEBYTES), nonce, key));
  if (JSON.parse(opened).text !== v.text) throw new Error(v.id + ': open differs');
  const c = s.crypto_secretbox_easy(plaintext, nonce, key);
  const comb = new Uint8Array(nonce.length + c.length); comb.set(nonce); comb.set(c, nonce.length);
  const box = s.to_base64(comb, s.base64_variants.ORIGINAL);
  const envJs = v.mode === 'password' ? JSON.stringify({ v: 1, mode: 'password', salt: env.salt, box }) : JSON.stringify({ v: 1, mode: 'key', box });
  if (envJs !== v.envelope) throw new Error(v.id + ': envelope differs');
  ok++;
}
console.log(`libsodium-wrappers-sumo ${s.SODIUM_VERSION_STRING}: ${ok}/${data.vectors.length} vectors identical (opslimit ${s.crypto_pwhash_OPSLIMIT_INTERACTIVE}, memlimit ${s.crypto_pwhash_MEMLIMIT_INTERACTIVE}, alg default ${s.crypto_pwhash_ALG_DEFAULT} = argon2id13 ${s.crypto_pwhash_ALG_ARGON2ID13})`);
