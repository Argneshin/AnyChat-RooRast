<?php
require_once __DIR__ . '/../../tests/bootstrap.php';

// escaping
test_assert(H::e('<script>') === '&lt;script&gt;', 'H::e must escape HTML');

// uid format
$uid = H::uid8();
test_assert(strlen($uid) === 8, 'uid must be 8 chars');
test_assert($uid !== '', 'uid must not be empty');

// random slug
$slug = H::randomSlug();
test_assert(preg_match('/^[a-z0-9]{6,12}$/', $slug) === 1, 'random slug format');

// username validation
test_assert(H::validUsername('abcd') === true, 'valid username accepted');
test_assert(H::validUsername('admin') === false, 'reserved username rejected');
test_assert(H::validUsername('a') === false, 'short username rejected');

// CSRF token
$token = H::csrfToken();
test_assert(is_string($token) && strlen($token) >= 32, 'csrf token generated');
test_assert(H::csrfCheck($token) === true, 'valid csrf accepted');
test_assert(H::csrfCheck('wrong') === false, 'invalid csrf rejected');

// rate limit works with DB
$rlKey = 'unit:test:key:' . bin2hex(random_bytes(8));
test_assert(H::rateLimit($rlKey, 2, 60) === true, 'first request allowed');
test_assert(H::rateLimit($rlKey, 2, 60) === true, 'second request allowed');
test_assert(H::rateLimit($rlKey, 2, 60) === false, 'third request blocked');

test_finish();