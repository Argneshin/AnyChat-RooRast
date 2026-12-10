# Security

## Webhook

- Secret token header validation.
- Update deduplication via webhook_updates table.
- Input validation on all Telegram update fields.

## Panel

- CSRF tokens on all state-changing forms.
- GET requests do not mutate state.
- Session regeneration after login; logout invalidates session.
- Secure, HttpOnly, SameSite cookies.
- RBAC permission checks in backend (default deny).
- Audit logging for sensitive actions.

## Data

- Prepared statements (SQL injection prevention).
- Output encoding (XSS prevention).
- Sender anonymity preserved in normal UI.
- Emergency access to sensitive data restricted to Super Admin with mandatory reason + audit.
- No secrets/tokens/passwords in Git.

## Media

- MIME validation by actual file content.
- Size limits enforced.
- Random safe filenames; non-executable storage path.

## Headers

- Security headers set in bootstrap.php (X-Frame-Options, X-Content-Type-Options, etc.).
