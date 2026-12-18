<?php

declare(strict_types=1);

// Deterministic test vectors for the YopassBundle share envelope v1 (php-sodium). Output: tests/vectors/yopass-v1.json.
// Fixed keys, nonces and salts so any implementation can reproduce them; real clients MUST use random ones.

function seq(int $start, int $len): string
{
    $s = '';
    for ($i = 0; $i < $len; ++$i) {
        $s .= chr(($start + $i) & 0xFF);
    }

    return $s;
}
function b64(string $b): string
{
    return sodium_bin2base64($b, \SODIUM_BASE64_VARIANT_ORIGINAL);
}
function b64u(string $b): string
{
    return sodium_bin2base64($b, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
}
function plain(string $text): string
{
    return json_encode(['kind' => 'text', 'text' => $text], \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
}
function env(string $mode, string $box, ?string $salt = null): string
{
    $e = $mode === 'password' ? ['v' => 1, 'mode' => 'password', 'salt' => $salt, 'box' => $box] : ['v' => 1, 'mode' => 'key', 'box' => $box];

    return json_encode($e, \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
}
function derive(string $password, string $salt): string
{
    return sodium_crypto_pwhash(\SODIUM_CRYPTO_SECRETBOX_KEYBYTES, $password, $salt, \SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, \SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, \SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
}

$out = [
    'format'     => 'yopass share envelope v1',
    'generator'  => 'php ' . \PHP_VERSION . ' ext-sodium (libsodium ' . \SODIUM_LIBRARY_VERSION . ')',
    'primitives' => [
        'secretbox' => 'crypto_secretbox_xsalsa20poly1305 (crypto_secretbox_easy): key 32, nonce 24, mac 16 (prefixed to the cipher text)',
        'pwhash'    => 'crypto_pwhash_argon2id (ALG_ARGON2ID13 = 2), opslimit 2 (INTERACTIVE), memlimit 67108864 (INTERACTIVE), parallelism 1, output 32, salt 16',
        'box'       => 'base64 standard alphabet with = padding (sodium_base64_VARIANT_ORIGINAL) of nonce(24) || mac(16) || cipher',
        'salt'      => 'base64 standard alphabet with = padding (ORIGINAL), 16 bytes => 24 characters',
        'key'       => 'URL fragment #decrypt_key=, base64 URL-safe alphabet without padding (URLSAFE_NO_PADDING), 32 bytes => 43 characters',
        'plaintext' => 'UTF-8 of JSON {"kind":"text","text":<string>} as JSON.stringify writes it: no whitespace, / and non-ASCII unescaped',
    ],
    'vectors' => [],
];

$cases = [
    ['id' => 'key-ascii', 'mode' => 'key', 'text' => 'correct horse battery staple', 'key' => seq(0x00, 32), 'nonce' => seq(0x40, 24)],
    ['id' => 'key-utf8', 'mode' => 'key', 'text' => 'pässwörd ✓ 🔐 a/b+c', 'key' => seq(0xA0, 32), 'nonce' => seq(0x00, 24)],
    ['id' => 'key-escapes', 'mode' => 'key', 'text' => "tab\tquote\"back\\slash\u{1}end", 'key' => seq(0x30, 32), 'nonce' => seq(0x90, 24)],
    ['id' => 'password-ascii', 'mode' => 'password', 'text' => 'db: s3cr3t', 'password' => 'correct horse battery staple', 'salt' => seq(0x10, 16), 'nonce' => seq(0x60, 24)],
    ['id' => 'password-utf8', 'mode' => 'password', 'text' => "línea 1\nlínea 2", 'password' => 'pässwörd', 'salt' => seq(0x20, 16), 'nonce' => seq(0x80, 24)],
];

foreach ($cases as $v) {
    $p      = plain($v['text']);
    $key    = $v['mode'] === 'password' ? derive($v['password'], $v['salt']) : $v['key'];
    $c      = sodium_crypto_secretbox($p, $v['nonce'], $key);
    $boxBin = $v['nonce'] . $c;
    $box    = b64($boxBin);
    $row    = ['id' => $v['id'], 'mode' => $v['mode'], 'text' => $v['text'], 'plaintextJson' => $p, 'plaintextHex' => bin2hex($p)];
    if ($v['mode'] === 'password') {
        $row += ['password' => $v['password'], 'passwordUtf8Hex' => bin2hex($v['password']), 'saltHex' => bin2hex($v['salt']), 'salt' => b64($v['salt'])];
    }
    $row += [
        'keyHex'           => bin2hex($key),
        'keyFragment'      => $v['mode'] === 'key' ? b64u($key) : null,
        'nonceHex'         => bin2hex($v['nonce']),
        'macHex'           => bin2hex(substr($c, 0, \SODIUM_CRYPTO_SECRETBOX_MACBYTES)),
        'cipherHex'        => bin2hex(substr($c, \SODIUM_CRYPTO_SECRETBOX_MACBYTES)),
        'boxHex'           => bin2hex($boxBin),
        'boxDecodedLength' => strlen($boxBin),
        'box'              => $box,
        'envelope'         => env($v['mode'], $box, $v['mode'] === 'password' ? b64($v['salt']) : null),
    ];
    $out['vectors'][] = $row;
}

// Size limit (max_ciphertext_bytes, default 700000 = /options max_payload_bytes): text = "a" x n, key 0x00.., nonce 0x40..
// The largest n whose envelope fits, and the next n that does not. Content too large to inline: lengths and SHA-256.
$limit = 700000;
$fit   = static fn (int $n): int => strlen(env('key', b64(seq(0x40, 24) . sodium_crypto_secretbox(plain(str_repeat('a', $n)), seq(0x40, 24), seq(0x00, 32)))));
$n     = 0;
for ($step = 1 << 20; $step > 0; $step >>= 1) {
    if ($fit($n + $step) <= $limit) {
        $n += $step;
    }
}
foreach (['size-at-limit' => $n, 'size-over-limit' => $n + 1] as $id => $len) {
    while ($id === 'size-over-limit' && $fit($len) <= $limit) {
        ++$len;
    }
    $p                    = plain(str_repeat('a', $len));
    $box                  = b64(seq(0x40, 24) . sodium_crypto_secretbox($p, seq(0x40, 24), seq(0x00, 32)));
    $e                    = env('key', $box);
    $out['sizeVectors'][] = [
        'id'         => $id, 'rule' => 'text = "a" repeated textLength; key = 00 01 .. 1f; nonce = 40 41 .. 57; mode key',
        'textLength' => $len, 'envelopeLength' => strlen($e), 'limit' => $limit,
        'expected'   => $id === 'size-at-limit' ? 'accepted' : '413 payload_too_large',
        'boxSha256'  => hash('sha256', $box), 'envelopeSha256' => hash('sha256', $e),
        'sha256Of'   => 'boxSha256 = SHA-256 of the base64 box STRING (ASCII), not of the decoded bytes; envelopeSha256 = SHA-256 of the envelope string',
    ];
}

// Payloads the API refuses with 422 invalid_payload (the whole `payload` string is given).
$good     = $out['vectors'][0]['box'];
$goodSalt = $out['vectors'][3]['salt'];
$neg      = [
    ['too-short', 'box decodes to 39 bytes (< nonce 24 + mac 16)', env('key', b64(seq(0, 39)))],
    ['exactly-mac', 'box decodes to 40 bytes: empty plaintext', env('key', b64(seq(0, 40)))],
    ['urlsafe-variant', 'URL-safe alphabet in the box', env('key', strtr(b64(seq(0xFB, 60)), '+/', '-_'))],
    ['no-padding', 'box padding stripped (PHP base64_decode strict accepts it: do not use it)', env('key', rtrim(b64(seq(0, 41)), '='))],
    ['whitespace', 'line break inside the box (PHP base64_decode strict accepts it: do not use it)', env('key', substr($good, 0, 20) . "\n" . substr($good, 20))],
    ['not-base64', 'characters outside the alphabet', env('key', 'not base64!')],
    ['non-canonical-bits', 'last base64 character carries non-zero unused bits', env('key', substr(b64(seq(0, 41)), 0, -3) . 'B==')],
    ['salt-short', 'password mode, salt decodes to 15 bytes', env('password', $good, b64(seq(0, 15)))],
    ['salt-in-key-mode', 'key mode with a salt member', json_encode(['v' => 1, 'mode' => 'key', 'salt' => $goodSalt, 'box' => $good], \JSON_UNESCAPED_SLASHES)],
    ['password-without-salt', 'password mode without salt', json_encode(['v' => 1, 'mode' => 'password', 'box' => $good], \JSON_UNESCAPED_SLASHES)],
    ['version-2', 'v is not 1', json_encode(['v' => 2, 'mode' => 'key', 'box' => $good], \JSON_UNESCAPED_SLASHES)],
    ['version-string', 'v is the string "1"', json_encode(['v' => '1', 'mode' => 'key', 'box' => $good], \JSON_UNESCAPED_SLASHES)],
    ['version-float', 'v is the number 1.0, not the integer literal 1', '{"v":1.0,"mode":"key","box":"' . $good . '"}'],
    ['version-true', 'v is the boolean true', '{"v":true,"mode":"key","box":"' . $good . '"}'],
    ['unknown-mode', 'mode is not key or password', json_encode(['v' => 1, 'mode' => 'auto', 'box' => $good], \JSON_UNESCAPED_SLASHES)],
    ['extra-member', 'a member besides v, mode, salt, box', json_encode(['v' => 1, 'mode' => 'key', 'box' => $good, 'key' => 'x'], \JSON_UNESCAPED_SLASHES)],
    ['duplicate-member', 'box given twice', '{"v":1,"mode":"key","box":"' . $good . '","box":"' . $good . '"}'],
    ['legacy-raw-box', 'a bare box without envelope (the reveal page still reads these; the API refuses them)', $good],
    ['not-an-object', 'JSON array', '[1,"key","' . $good . '"]'],
];
foreach ($neg as [$id, $reason, $payload]) {
    $out['invalid'][] = ['id' => $id, 'reason' => $reason, 'payload' => $payload, 'expected' => '422 invalid_payload'];
}

// Edge cases the envelope check ACCEPTS (they are not revealable text payloads; they test the validator's bounds).
$out['acceptedEdge'][] = [
    'id'       => 'min-box-41', 'reason' => 'box decodes to exactly 41 bytes (nonce 24 + mac 16 + 1 plaintext byte "x"), the minimum accepted',
    'payload'  => env('key', b64(seq(0x40, 24) . sodium_crypto_secretbox('x', seq(0x40, 24), seq(0x00, 32)))),
    'boxHex'   => bin2hex(seq(0x40, 24) . sodium_crypto_secretbox('x', seq(0x40, 24), seq(0x00, 32))),
    'expected' => 'accepted (201); reveal fails: the plaintext is not {"kind":"text",...}',
];

echo json_encode($out, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR), "\n";
