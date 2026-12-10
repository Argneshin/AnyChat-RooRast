<?php
$files = [
    __DIR__ . '/Unit/HelpersTest.php',
    __DIR__ . '/Unit/RbacTest.php',
    __DIR__ . '/Unit/AuditTest.php',
    __DIR__ . '/Unit/BroadcastTest.php',
    __DIR__ . '/Unit/MigrationTest.php',
    __DIR__ . '/Integration/DatabaseTest.php',
];
foreach ($files as $file) {
    require $file;
}