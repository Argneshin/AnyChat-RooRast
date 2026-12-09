<?php
require_once __DIR__ . '/../core/bootstrap.php';

$testFailures = [];

function test_assert(bool $condition, string $message): void
{
    global $testFailures;
    if (!$condition) {
        $testFailures[] = $message;
    }
}

function test_finish(): void
{
    global $testFailures;
    if ($testFailures) {
        foreach ($testFailures as $failure) {
            fwrite(STDERR, "FAIL: " . $failure . PHP_EOL);
        }
        exit(1);
    }
    echo "All tests passed." . PHP_EOL;
    return;
}