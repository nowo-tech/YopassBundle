<?php
declare(strict_types=1);
// Deterministic test vectors for the YopassBundle payload contract (php-sodium).
function seq(int $start, int $len): string { $s=''; for($i=0;$i<$len;$i++){ $s.=chr(($start+$i)&0xff);} return $s; }
function b64(string $b): string { return sodium_bin2base64($b, SODIUM_BASE64_VARIANT_ORIGINAL); }
function b64u(string $b): string { return sodium_bin2base64($b, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING); }
function plain(string $text): string { return json_encode(['kind'=>'text','text'=>$text], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); }
$out = ['generator'=>'php '.PHP_VERSION.' ext-sodium (libsodium '.SODIUM_LIBRARY_VERSION.')', 'vectors'=>[]];
$key = [
  ['id'=>'key-ascii','text'=>'correct horse battery staple','key'=>seq(0x00,32),'nonce'=>seq(0x40,24)],
  ['id'=>'key-utf8','text'=>"pässwörd ✓ 🔐 a/b+c",'key'=>seq(0xa0,32),'nonce'=>seq(0x00,24)],
];
foreach ($key as $v) {
  $p = plain($v['text']);
  $c = sodium_crypto_secretbox($p, $v['nonce'], $v['key']);
  $box = b64($v['nonce'].$c);
  $env = json_encode(['v'=>1,'mode'=>'key','box'=>$box], JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
  $out['vectors'][] = ['id'=>$v['id'],'mode'=>'key','text'=>$v['text'],'plaintextJson'=>$p,'plaintextHex'=>bin2hex($p),
    'keyHex'=>bin2hex($v['key']),'keyFragment'=>b64u($v['key']),'nonceHex'=>bin2hex($v['nonce']),
    'boxDecodedLength'=>strlen($v['nonce'].$c),'box'=>$box,'envelope'=>$env];
}
$pw = [
  ['id'=>'password-ascii','text'=>'db: s3cr3t','password'=>'correct horse battery staple','salt'=>seq(0x10,16),'nonce'=>seq(0x60,24)],
  ['id'=>'password-utf8','text'=>'línea 1\nlínea 2','password'=>"pässwörd",'salt'=>seq(0x20,16),'nonce'=>seq(0x80,24)],
];
foreach ($pw as $v) {
  $text = str_replace('\n', "\n", $v['text']);
  $p = plain($text);
  $k = sodium_crypto_pwhash(SODIUM_CRYPTO_SECRETBOX_KEYBYTES, $v['password'], $v['salt'], SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
  $c = sodium_crypto_secretbox($p, $v['nonce'], $k);
  $box = b64($v['nonce'].$c);
  $env = json_encode(['v'=>1,'mode'=>'password','salt'=>b64($v['salt']),'box'=>$box], JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
  $out['vectors'][] = ['id'=>$v['id'],'mode'=>'password','text'=>$text,'plaintextJson'=>$p,'plaintextHex'=>bin2hex($p),
    'password'=>$v['password'],'passwordUtf8Hex'=>bin2hex($v['password']),'saltHex'=>bin2hex($v['salt']),'salt'=>b64($v['salt']),
    'argon2id'=>['alg'=>'argon2id13 (crypto_pwhash_ALG_ARGON2ID13 = ALG_DEFAULT)','opslimit'=>SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,'memlimitBytes'=>SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,'outputBytes'=>32],
    'derivedKeyHex'=>bin2hex($k),'nonceHex'=>bin2hex($v['nonce']),'boxDecodedLength'=>strlen($v['nonce'].$c),'box'=>$box,'envelope'=>$env];
}
// Malformed payloads the API must refuse with 422 invalid_payload.
$good = $out['vectors'][0]['box'];
$out['invalid'] = [
  ['id'=>'too-short','reason'=>'decoded 39 bytes < 40 (nonce 24 + MAC 16)','box'=>b64(seq(0,39))],
  ['id'=>'exactly-mac','reason'=>'decoded 40 bytes: nonce + MAC, empty plaintext (refused: minimum is 41)','box'=>b64(seq(0,40))],
  ['id'=>'urlsafe-variant','reason'=>'URL-safe alphabet in the box (box uses the standard alphabet with padding)','box'=>strtr(b64(seq(0xfb,60)),'+/','-_')],
  ['id'=>'no-padding','reason'=>'padding stripped','box'=>rtrim(b64(seq(0,41)),'=')],
  ['id'=>'whitespace','reason'=>'line break inside the base64','box'=>substr($good,0,20)."\n".substr($good,20)],
  ['id'=>'not-base64','reason'=>'characters outside the alphabet','box'=>'not base64!'],
  ['id'=>'salt-short','reason'=>'password mode salt decodes to 15 bytes','salt'=>b64(seq(0,15)),'box'=>$good],
];
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR), "\n";
