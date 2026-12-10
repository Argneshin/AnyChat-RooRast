# Telegram E2E Test Plan

This plan verifies the BLOCKED items from the upgrade report.
Run it when a test Telegram account and (for Stars) a test payment are available.

## Prerequisites

- Test Telegram account (not an admin of the bot).
- Admin account with Super Admin role.
- Bot token and webhook active on production.
- Access to production DB and error log for verification.

## Scenario 1: /start and main menu

1. Send `/start` to the bot as the test account.
2. Expected: welcome message + main keyboard (لینک‌های من, پیام‌های من, آمار من, تنظیمات, راهنما, پشتیبانی).
3. Tap each button. Expected: each responds, no dead buttons.
4. Verify: webhook returns 200, no PHP errors in error log.

## Scenario 2: Anonymous link creation and messaging

1. Test account creates a personal link (default).
2. Copy the link URL.
3. From a second test account, open the link and send a text message.
4. Expected: sender identity NOT shown to receiver; message delivered.
5. Receiver replies. Expected: reply delivered to original sender.
6. Receiver reacts (👍). Expected: reaction saved and shown.
7. Receiver reports the message. Expected: report created with status pending.

## Scenario 3: Block

1. Receiver blocks the sender.
2. Sender sends another message via the same link.
3. Expected: message not delivered (blocked).
4. Receiver unblocks. Expected: future messages delivered.

## Scenario 4: Media

1. Sender sends an image via the link.
2. Expected: image delivered to receiver with correct media type.
3. Sender sends a file over size limit. Expected: rejected with error.

## Scenario 5: Settings

1. Test account opens settings → categories.
2. Toggle hide_name, tagging, delivery mode, safe mode.
3. Expected: each change persisted and reflected in stats.
4. Set welcome text, then disable with "-".
5. Expected: welcome text saved / cleared.

## Scenario 6: Link management

1. Create a custom link (slug).
2. Disable link, send message via it. Expected: rejected (link inactive).
3. Re-enable link. Expected: messages accepted.
4. Add a link admin. Expected: admin can view/reply.
5. Delete link. Expected: removed from list.

## Scenario 7: Channels

1. Add a channel (bot must be admin).
2. Send a message via link. Expected: forwarded to channel if configured.

## Scenario 8: Stars payment

1. Trigger stars_show (no active exemption).
2. Complete a real Stars payment (requires test Stars balance).
3. Expected: payment recorded in star_payments, exemption active for 30 days.
4. Verify duplicate payment rejected (replay).

## Scenario 9: Admin panel

1. Login as Super Admin.
2. Dashboard: verify all stats match DB counts.
3. Users: search by id/username, filter by status/level, paginate.
4. Ban a user → verify is_banned=1 and audit log entry.
5. Assign/revoke role → verify user_roles table and audit log.
6. Reports: move report pending→reviewing→resolved, add note + decision reason.
7. Verify audit log shows all actions.
8. Broadcasts: create campaign, verify queue populated (do not send to real users in test).
9. Payments: verify list/search/filter.

## Scenario 10: Security

1. Webhook without secret header → 403.
2. Replay same update_id → ignored (dedup).
3. CSRF: submit panel form without token → 403.
4. IDOR: access another user's data via URL manipulation → 403/404.
5. XSS: submit message with <script> → escaped in output.

## Verification queries (run on DB after each scenario)

```sql
SELECT COUNT(*) FROM rc_users;
SELECT COUNT(*) FROM rc_messages;
SELECT COUNT(*) FROM rc_reports WHERE status='pending';
SELECT * FROM rc_audit_logs ORDER BY id DESC LIMIT 20;
SELECT * FROM rc_webhook_updates ORDER BY update_id DESC LIMIT 5;
```

## Blocked items mapping

- Real Telegram E2E → Scenario 1-7 (needs test account)
- Stars payment → Scenario 8 (needs test Stars)
- Staging → not available; document limitation

## Pass criteria

All scenarios complete without PHP errors, correct DB state, audit entries present.