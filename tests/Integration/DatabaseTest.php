<?php
require_once __DIR__ . '/../../tests/bootstrap.php';

$required = [
    'users', 'messages', 'links', 'channels', 'blocks', 'reports',
    'sessions', 'settings', 'logs', 'spam', 'plaques', 'star_payments',
    'rate_limits', 'webhook_updates', 'roles', 'permissions', 'role_permissions',
    'user_roles', 'audit_logs', 'migrations', 'broadcast_campaigns', 'broadcast_queue',
];
foreach ($required as $table) {
    $exists = Db::value(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
        [Db::prefix() . $table]
    );
    test_assert((int) $exists === 1, "table {$table} must exist");
}

// anonymous privacy column
$cols = Db::all("SHOW COLUMNS FROM {p}users");
$names = array_column($cols, 'Field');
test_assert(in_array('hide_name', $names, true), 'hide_name column exists');

test_finish();