# Features

## Status legend

- ✅ Implemented and tested
- ⚠️ Implemented, partially tested
- ❌ Not implemented / removed

## Core

- ✅ Anonymous messaging via personal link
- ✅ Reply, reactions, report, block
- ✅ Media messages
- ✅ Link management (multiple links, admins, sleep, filter, safe mode)
- ✅ Welcome text, delivery modes
- ✅ Channels, plaques, stars exemption
- ✅ Stats, shortcuts
- ✅ Settings categories

## Admin panel

- ✅ Dashboard with real DB stats
- ✅ User management (search/filter/pagination/ban/role)
- ✅ Message management
- ✅ Reports workflow (pending/reviewing/resolved/rejected/escalated)
- ✅ Settings (categorized)
- ✅ Logs (paginated)
- ✅ Audit log (paginated/filter/search)
- ✅ Broadcasts (campaigns + queue stats)
- ✅ Payments (star_payments)
- ✅ Roles & permissions (view)

## Removed (by design)

- ❌ Random anonymous chat / stranger matching
- ❌ Whisper
- ❌ Gender setting (leftover cleaned)

## RBAC

- ✅ roles, permissions, role_permissions, user_roles
- ✅ Default deny, backend checks
- ✅ Config admins always full access

## Broadcast

- ✅ DB-based queue, rate limiting, retry, flood control
- ✅ Campaign lifecycle (draft → sending → paused → cancelled → done)

## Audit

- ✅ Independent audit_logs table, scrubbed metadata, pagination/filter/search
