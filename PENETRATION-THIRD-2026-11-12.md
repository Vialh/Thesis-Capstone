# Third local penetration assessment — 12 November 2026

**Remediation update:** Both security findings and the calculation defect below have now been fixed locally. The probes were converted to secure-behavior regressions and expanded. Final verification: **260 tests / 4,648 assertions passed**; dependency audit returned no advisories. See `SECURITY-REMEDIATION-THIRD-2026-11-12.md`, including the note about previously stored overlength bcrypt passwords. The original assessment below is retained as historical evidence.

## Outcome

Previous security regressions continue to pass. This assessment reproduced **two remaining security issues** and **one calculation robustness defect** through nine additional test cases. The full suite completed with **246 tests / 4,490 assertions passing**. Passing includes explicitly labeled finding probes that assert vulnerable behavior; it does not mean all vulnerabilities are fixed.

No application fixes or package updates were made in this pass. Added artifacts: `tests/Feature/ThirdPenetrationAssessmentTest.php`, `SECURITY-DEPENDENCY-AUDIT-THIRD-2026-11-12.json`, and this report.

## Scope and method

Local source-assisted testing on PHP 8.5.9 / PHPUnit 12.5.33. All database operations used isolated SQLite in memory. Session replay cases used actual sign-in cookies with database and file drivers; file storage was faked. Authentication/session/redirect services were reset between simulated clients so their cached references did not leak one client's state into another's requests.

No hosted server, production database, production records, external network perimeter or destructive load test was involved. The suite includes the prior tests for CSRF, authorization, uploads, injection/output escaping, backups, account archiving and password validation.

## 1. Medium — Password reset does not revoke existing file sessions

Locations: `AccountController::update`, `PasswordRecoveryController::review`, `AuthController::changePassword`, and the session checks in `EnsureActiveAccount`.

The per-account session marker introduced for archiving is not rotated during these password-reset flows. Their explicit session deletion applies only to the database driver.

Two real-cookie replay scenarios were reproduced with `session.driver=file`:

1. An employee signs in. A super-admin replaces the employee's password through account management. The employee's original cookie still opens the employee dashboard without the replacement password.
2. An employee signs in. An administrator approves recovery and issues a temporary password. A separate legitimate employee session uses it and completes the required password change. The original pre-recovery cookie still opens the dashboard without either new password.

Both scenarios were also tested with database sessions as controls: the old cookie was rejected and redirected to sign-in. **The finding is conditional on a file-session deployment; it was not reproduced with the tested database configuration.** Other non-database drivers were not executed.

Impact: a captured, still-live session can survive the password reset intended to recover control of an account. Normal idle expiration still applies; the probe replayed promptly and did not bypass the three-minute timeout. During approved recovery, the first-password-change restriction remains in place until the legitimate user completes the change; the successful replay was after that completion.

Recommendation: apply persistent session revocation consistently to all password resets/recovery approvals and password-change paths, across session drivers. Reuse the per-account revocation mechanism, with explicit handling for a legitimate current session that should be retained, and regenerate that session after successful reauthentication. Preserve one-use temporary-password enforcement. OWASP discusses reauthentication and session renewal after risk events in its [Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html).

Evidence: the four `resetScenarios` cases in `ThirdPenetrationAssessmentTest` (two finding cases and two secure database controls).

## 2. Low — Accepted long passwords exceed bcrypt's effective input length

Locations: `app/Support/PasswordPolicy.php`, the bcrypt-backed password cast, and password verification during sign-in.

Reproduction using account management:

1. An authenticated super-admin confirms their own password and sets another admin's password to 72 lowercase `a` characters followed by `A1!`.
2. The 75-character value satisfies the shared policy and is saved.
3. After signing out, sign in as that admin using only the 72 lowercase `a` characters. Authentication succeeds even though the uppercase letter, number and symbol were omitted.

The policy accepts up to 255 characters, but the configured bcrypt hashing ignores bytes after byte 72. The [PHP password_hash documentation](https://www.php.net/manual/en/function.password-hash.php) documents this bcrypt limit; the behavior was also verified through the application's actual password-setting and login endpoints.

Impact: the application can silently discard a chosen password suffix, including all of its policy-required character types, and authenticate with a different string. This is an input-length/cryptographic-policy mismatch. **It does not reveal an existing user's password or grant access without knowledge/guessing of its effective prefix.** The low rating reflects the crafted-password prerequisite and lack of a demonstrated victim-account compromise.

Recommendation: either enforce a byte-aware maximum of 72 bytes while bcrypt is used, with clear validation before hashing, or migrate deliberately to a supported hash that processes the entire accepted password. Account for multibyte input; a character-count-only limit is insufficient. Validate every password-setting path and add exact-password/suffix-difference tests. Existing long passwords may require an explicit reset/migration policy.

Evidence: `test_long_password_can_be_authenticated_without_its_required_character_suffix`.

## 3. Low robustness defect — Large accepted reseller orders overflow discount allocation

Location: `app/Http/Controllers/SalesController.php:337–342`.

An isolated product priced at PHP 1,000 with 100,000 units in stock is checked out as a 100,000-unit reseller order with a 15% discount. Checkout validation succeeds and the payment summary renders. Recording the sale reaches discount allocation, where multiplying the discount in cents by the line subtotal exceeds PHP's integer range. The product becomes a float, and `intdiv()` throws a `TypeError`.

The probe disabled exception rendering to verify the exact exception from the actual payment route, rather than infer the cause from a generic error page. Under normal exception handling this would be a server error.

Impact: this accepted high-value order cannot be recorded. The transaction rolls back: **no sale or stock movement was recorded and stock was unchanged**. This is a bounded calculation/availability defect, not demonstrated data corruption, arbitrary code execution or service-wide denial of service. It requires a sufficiently large legitimate-priced/stocked order.

Recommendation: validate supported order totals before checkout and recording, and use overflow-safe allocation arithmetic. Include boundary cases for large subtotals, multiple lines, discounts and the payment/storage limits. Return actionable validation feedback for unsupported totals.

Evidence: `test_large_reseller_order_fails_atomically_in_discount_allocation`.

## Additional protections verified

- Thirty malformed login submissions consume the network budget; a subsequent valid-format attempt is throttled. The account-level limiter is not evaded through controller validation failures.
- One employee cannot replay another employee's material-adjustment request key. The second request is rejected and stock is increased only once.
- A forged `user_id` in the notification-read action cannot mark another user's private notification as read.
- Both database-session password-reset scenarios reject the old cookie, providing controls for the file-session findings.
- All earlier penetration regression tests still run and pass, including archive/reactivation revocation under both database and file sessions and centralized password policy checks.

## Verification and limits

- New focused cases: **9 tests / 137 assertions passed**.
- Complete suite: **246 tests / 4,490 assertions passed**, 27.978 seconds.
- Live `composer audit --locked --format=json`: exit code 0, no advisories and no abandoned packages. Raw output saved in `SECURITY-DEPENDENCY-AUDIT-THIRD-2026-11-12.json`.
- `git diff --check`: passed. Git also emitted an informational line-ending normalization warning for an existing modified file.

Frontend dependencies were not audited: no npm lockfile was found in the assessed root project. Hosting/TLS/proxy settings, browser execution, alternate cache-backed session drivers, timing enumeration, race conditions and sustained load were not exhaustively tested. This report is a bounded local assessment, not a security certification. The two security issues and the calculation defect above remain unfixed in this pass.
