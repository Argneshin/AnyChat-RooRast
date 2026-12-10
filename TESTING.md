# Testing

## Run

```bash
php tests/run.php
```

## Test suites

- Unit: RbacTest, AuditTest, BroadcastTest, MigrationTest
- Integration: DatabaseTest

## Requirements

- Configured `config.local.php` with DB credentials.
- Tests run against real database.

## Adding tests

Add test files in `tests/Unit/` or `tests/Integration/` and register in `tests/run.php`.
