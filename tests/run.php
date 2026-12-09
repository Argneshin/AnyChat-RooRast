<?php
$files = [
    __DIR__ . '/Unit/HelpersTest.php',
    __DIR__ . '/Integration/DatabaseTest.php',
];
foreach ($files as $file) {
    require $file;
}