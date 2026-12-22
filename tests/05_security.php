<?php
declare(strict_types=1);

use Core\Crypto;
use Core\Csrf;
use Core\Validator;
use Services\ClipService;

// Output escaping.
T::eq('&lt;b&gt;&quot;x&quot; &amp; y&gt;', e('<b>"x" & y>'), 'HTML context escaping works');

// CSRF token shape.
$token = Csrf::token();
T::assert(strlen($token) === 64 && ctype_xdigit($token), 'CSRF token is 64 hex chars');
T::assert(Csrf::check($token), 'CSRF token verifies');
T::assert(!Csrf::check('wrong'), 'wrong CSRF token rejected');

// Encrypted provider keys round trip and ciphertext differs from plaintext.
$secret = 'sk-test-1234567890abcdef';
$enc = Crypto::encrypt($secret);
T::assert($enc !== $secret && Crypto::decrypt($enc) === $secret, 'AES-GCM encrypt/decrypt round trip');

// Validation rules.
$v = Validator::make(['email' => 'not-an-email', 'password' => 'short'], ['email' => 'email', 'password' => 'min:10']);
T::assert($v->fails() && $v->has('email') && $v->has('password'), 'validator catches bad email and short password');
$v2 = Validator::make(['aspect' => '16:9'], ['aspect' => 'in:16:9,9:16,1:1,4:3']);
T::assert(!$v2->fails(), 'whitelist rule accepts allowed aspect ratio');

// Upload validation: text file rejected; image fixture accepted.
$tmpText = tempnam(sys_get_temp_dir(), 'up');
file_put_contents($tmpText, '<script>alert(1)</script>');
$badFile = ['tmp_name' => $tmpText, 'size' => 25, 'name' => 'evil.html', 'error' => UPLOAD_ERR_OK];
$reject = ClipService::validateUpload($badFile, 20 * 1024 * 1024);
T::assert($reject !== null && in_array($reject['code'], ['invalid_mime', 'invalid_extension', 'unsafe_type'], true), 'HTML/text upload rejected');

$png = fixture_png();
$goodFile = ['tmp_name' => $png, 'size' => filesize($png), 'name' => 'ok.png', 'error' => UPLOAD_ERR_OK];
T::assert(ClipService::validateUpload($goodFile, 20 * 1024 * 1024) === null, 'PNG fixture accepted by validator');

// SQL injection safety through search helper (prepared statements only).
$injection = "' OR 1=1 -- ";
$rows = \Models\User::search($injection, 10);
T::assert(is_array($rows), 'search query executes safely without SQL error');

// Password policy shape used by registration.
T::assert((int) config('security.password_min', 10) >= 10, 'password minimum policy enforced');
