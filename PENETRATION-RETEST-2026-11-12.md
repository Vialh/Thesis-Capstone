# Second local penetration assessment — 12 November 2026

**Remediation update:** Both findings below have now been fixed locally. The finding probes were converted to secure-behavior regressions and expanded to cover file/database sessions, both account deactivation paths, and owner password routes. Final verification: **237 tests / 4,353 assertions passed**. See `SECURITY-REMEDIATION-SECOND-2026-11-12.md`. The assessment below is retained as historical evidence.

## Outcome

The previous four fixes passed their regression checks. Thirteen additional probes reproduced **two additional issues** and verified eleven other security behaviors. The full suite completed with **222 tests and 4,172 assertions passing**. Two finding probes intentionally assert vulnerable current behavior, so a passing suite does not mean there are no remaining security issues.

No application fixes were made during this assessment. New artifacts are the additional test file, refreshed dependency advisory evidence, and this report. Earlier local edits remain in place.

## Scope and method

Source-assisted local application testing using PHP 8.5.9 / PHPUnit 12.5.33 and an isolated SQLite database in memory. Most requests use the normal array test-session driver. The session replay probe explicitly uses database-backed sessions stored in that same in-memory database, real sign-in responses and session cookies, and resets the authentication guard/session store between simulated clients. CSRF verification was explicitly enabled for its probe by overriding only the framework's unit-test shortcut.

No hosted server, production records, external database, network perimeter, or destructive load testing was involved. Storage was faked for upload and backup probes.

## New finding 1 — Medium: old session regains access after rapid account reactivation

Locations: `app/Http/Controllers/AccountController.php:131` and `:143`; `app/Http/Middleware/EnsureActiveAccount.php`.

Reproduction:

1. Sign in as an employee and retain the returned session cookie.
2. In a separate administrator session, archive the employee through the account archive endpoint.
3. Leave the employee cookie unused while the account is inactive.
4. Restore the employee through the administrator's restore endpoint.
5. Replay the employee's original cookie without supplying credentials. `/employee/dashboard` returns 200 and authenticates the employee.

Archiving changes status but does not revoke the saved session. The active-account middleware invalidates a session only when that session makes a request while the account is inactive. After reactivation, an untouched old session passes the status check again.

Impact: a previously captured session can regain access after reactivation. **The existing three-minute idle timeout materially limits this scenario:** the replay must fall within the remaining idle window, as it did in this immediate-replay probe. This was not a bypass of inactivity expiration or password verification. The medium rating reflects session revocation failing at an account security transition; practical severity depends on the account's privileges and reactivation timing.

Recommendation: revoke sessions during archiving, rather than waiting for an inactive user's next request. For the configured database driver, delete that user's sessions as part of the archive operation. A per-user authentication/session version checked on every request can enforce revocation consistently across supported session drivers. Also define appropriate revocation rules for role and password changes. Add a regression requiring fresh credentials after reactivation.

Evidence test: `SecondPenetrationAssessmentTest::test_pre_archive_session_becomes_valid_again_after_account_reactivation`.

## New finding 2 — Low: account management bypasses the admin password policy

Locations: `app/Http/Controllers/AccountController.php:155`; compare `AdminSettingsController::update` and `AuthController::changePassword`.

An authenticated super-admin who confirms their own correct password can set another active admin's password to `aaaaaaaa` through account management. The change succeeds, `must_change_password` remains false, and that admin can immediately sign in with the weak replacement password. Dedicated admin settings and first-login password setup enforce additional strength rules that this alternate write path omits.

Impact: password strength requirements differ across write paths and permit a weak, reusable privileged-account password. **This requires an authorized super-admin and their current password; it is not an unauthenticated takeover or a role escalation.** The low rating reflects that prerequisite.

Recommendation: centralize password validation across every password-setting flow, with a consistent strength policy and checks against common/compromised choices. Consider requiring the account holder to replace administrator-issued passwords on first use, as onboarding already does. OWASP discusses password length, weak-password screening and related controls in its [Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).

Evidence test: `SecondPenetrationAssessmentTest::test_owner_can_set_a_weak_admin_password_via_account_management`.

## Other probe results

| Probe | Observed result |
| --- | --- |
| Employee requests to admin/owner actions | Twelve tested read/write actions denied; roles/status/audit unchanged |
| Regular admin invoking owner controls or resetting peer password | Denied; peer password unchanged |
| CSRF with unit-test bypass disabled | Cross-site tokenless write rejected with 419; valid-token control succeeds |
| Stored HTML in category details and sales catalog | Payload escaped in returned markup; no raw injected image element |
| SQL-style search/filter payloads | Search returns no unrelated products; invalid report filter rejected; records preserved |
| Forged cashier identity, totals and discounts | Server retains authenticated cashier and correct price |
| Duplicate sale payment | One sale recorded and stock decremented only once |
| SVG and PHP masquerading as image | Both rejected; no product/image/file persisted |
| Backup authentication-code tampering | Review rejected; no restore preview or uploaded backup persisted |
| Inactive account submitting checkout | Rejected before recording a sale or changing stock |
| Legacy image traversal (`products/../../.env`) | 404; no file contents returned |
| Guest catalog/report/account/backup access | Tested private routes redirect to sign-in |

The sales tampering and duplicate-payment checks are combined in one test, hence thirteen new tests total including the two finding probes.

## Previous fixes and dependency recheck

The six tests in `PenetrationAssessmentTest.php` continue to pass: login budgets survive spoofed/changing client addresses, configured proxies preserve intended HTTPS/client-IP behavior, untrusted forwarding headers are ignored, recovery messages are uniform, password confirmation is required for email changes, and password-guess budgets are shared across sensitive actions.

The refreshed `composer audit --locked --format=json` returned exit code 0, no advisories and no abandoned packages. Raw result: `SECURITY-DEPENDENCY-AUDIT-RETEST-2026-11-12.json`. This result concerns currently locked PHP dependencies and the advisory database at check time. Frontend dependency audit was not performed; no npm lockfile is present.

`git diff --check` passed. Complete PHPUnit suite: **222 tests / 4,172 assertions passed**, including the two explicitly labeled finding probes.

## Limits and next work

Fix session revocation and unify password-setting rules, then invert the two finding probes into secure-behavior regressions. Recheck the real deployment's proxy trust, TLS, cookies, browser protections, and access to private files separately. Returned-markup escaping was tested; browser JavaScript execution and DOM behavior were not assessed. Timing-based recovery enumeration, concurrency races, sustained guessing/load, and alternative deployment/session-driver combinations were not exhaustively tested.
