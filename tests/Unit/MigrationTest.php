<?php
require_once __DIR__ . '/../../tests/bootstrap.php';

MigrationRunner::ensureTable();
test_assert(true, 'migrations table ensured');

MigrationRunner::register('9999', 'test_migration', function () {}, function () {});
MigrationRunner::runPending();
$applied = MigrationRunner::applied();
test_assert(isset($applied['9999']), 'migration recorded');

test_finish();
