# Failure feedback verification — 12 November 2026

Fixed and tested four issues:

1. Notification unread indicators now clear only after the mark-as-read endpoint returns a non-redirected HTTP 204. HTTP errors, an HTTP-200 login redirect, unexpected success bodies and network failures retain the badge/unread styling and allow retry. An explicit timeout prevents a permanently disabled action.
2. Error-page and JSON sign-in destinations now use the authenticated role or a whitelisted login-route preference retained after session invalidation. Admins and Super Admins return to Admin sign-in; Employees return to Employee sign-in. No arbitrary return URL is accepted. Archived/restored sessions still log out and return unauthorized responses to JSON requests.
3. Product catalog and material-picker requests now use the shared request error handler. Session expiry is explained and offers an explicit sign-in link without automatically discarding draft entries. Sales draft restoration waits for the shared script to load.
4. Stock/restock requests normalize network/timeout failures and use safe HTTP messages. Native technical connection text and server debug details are not displayed. Delivery/request keys and entered values remain intact; no write is automatically retried. History-check guidance is shown before retrying a save whose outcome is uncertain.

Automated verification: 196 PHP tests passed (3,860 assertions), including new role-specific sign-in, revoked/expired session and notification mutation tests. All four JavaScript regression scripts passed, including notification failure/success, safe network/timeout messages, login-redirect and untrusted-link cases.

Browser verification used a new SQLite database and separate encryption key, sessions, cache, logs, local/public storage and in-memory mail. Test-only failure simulation existed solely in the disposable server router, never production routes. A redirected notification update retained unread state; a subsequent real 204 cleared it. The 419 page linked to Admin sign-in. Product and linked-material searches showed session-expiry guidance with the correct sign-in link. Simulated stock/restock HTTP 503 responses contained private diagnostic text, but the UI displayed safe guidance and retained quantity, notes and supplier values. Database checks confirmed no stock movement or restock delivery was recorded. Native offline and abort errors were covered by script tests rather than changing the browser's network settings.

Security checks remain active: authentication, archived-account checks, idle expiry, password-change requirements, CSRF checks, role restrictions, request limits, restore epoch invalidation, session/write locking and write idempotency. No live shop records were used or changed. The temporary server was stopped and its disposable data removed after verification.

Evidence: notification-failure-preserves-unread.png, search-session-feedback-fixed.png, stock-failure-guidance-fixed.png and restock-failure-guidance-fixed.png.

## Five-minute login timer and final verification

Both Employee and Admin login limit windows now use 300 seconds. The six-attempt account limit and broader network protection remain enabled. A simulated-time regression verifies a 300-second Retry-After, continued blocking after 61 seconds, and availability after the five-minute window expires. The on-form countdown continues to use the actual remaining server wait time.

Final pre-push checks: 197 PHP tests passed (3,904 assertions), and all four JavaScript regression scripts passed.
