<?php
require_once __DIR__ . '/../../tests/bootstrap.php';

// roles seeded
$roles = Rbac::allRoles();
test_assert(count($roles) >= 5, 'at least 5 roles seeded');

// permissions seeded
$perms = Rbac::allPermissions();
test_assert(count($perms) >= 10, 'permissions seeded');

// super_admin has all permissions
$superRole = Db::one("SELECT id FROM {p}roles WHERE slug = 'super_admin' LIMIT 1");
test_assert($superRole !== null, 'super_admin role exists');

// assign role
$testUser = 999999;
Db::run("INSERT IGNORE INTO {p}users (id, uid, created_at, updated_at) VALUES (?, ?, ?, ?)", [$testUser, 'TESTUSER', time(), time()]);
Rbac::assignRole($testUser, 'moderator', null);
test_assert(Rbac::hasRole($testUser, 'moderator'), 'role assigned');
test_assert(Rbac::has($testUser, 'reports.handle'), 'moderator has reports.handle');
test_assert(!Rbac::has($testUser, 'settings.edit'), 'moderator lacks settings.edit');

// revoke
Rbac::revokeRole($testUser, 'moderator');
test_assert(!Rbac::hasRole($testUser, 'moderator'), 'role revoked');

// cleanup
Db::run("DELETE FROM {p}users WHERE id = ?", [$testUser]);
Db::run("DELETE FROM {p}user_roles WHERE user_id = ?", [$testUser]);

test_finish();
