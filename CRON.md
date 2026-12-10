# Cron

## Endpoint

`cron.php` — run periodically (every minute recommended).

## Jobs

- Broadcast queue processing (batched, rate-limited).
- Cleanup (rate limits, old webhook updates).
- Atomic lock prevents concurrent execution.

## Setup (cPanel)

Add cron job:
```
* * * * * /usr/bin/php /path/to/cron.php >> /path/to/cron.log 2>&1
```

## Lock

Cron uses DB-based atomic lock to prevent overlapping runs.
