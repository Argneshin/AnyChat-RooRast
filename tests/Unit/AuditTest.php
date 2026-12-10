<?php
require_once __DIR__ . '/../../tests/bootstrap.php';

$before = Audit::count();
Audit::log(1, 'test_action', 'test', 42, 'success', 'reason', ['foo' => 'bar']);
$after = Audit::count();
test_assert($after === $before + 1, 'audit log inserted');

$rows = Audit::recent(5, 0, 'test_action');
test_assert(count($rows) >= 1, 'audit recent filter works');
test_assert($rows[0]['target_id'] === '42', 'target id stored');

// scrub sensitive
Audit::log(1, 'secret_action', 'test', 1, 'success', '', ['password' => 'hunter2']);
$latest = Audit::recent(1, 0, 'secret_action');
$meta = json_decode((string) $latest[0]['meta'], true);
test_assert(($meta['password'] ?? '') === '[redacted]', 'sensitive data scrubbed');

test_finish();
