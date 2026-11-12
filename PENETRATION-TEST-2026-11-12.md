# Local security assessment — 12 November 2026

**Remediation update:** The findings below describe the original assessment. The four reproduced weaknesses have since been fixed locally, the affected PHP packages updated, and the probes converted to secure-behavior regression tests. Final verification: 209 tests / 4,078 assertions passed; Composer reports no known dependency advisories. See `SECURITY-REMEDIATION-2026-11-12.md` for changes and deployment requirements.

Scope: the Laravel application in this workspace. Source review, isolated application request probes using SQLite in memory, existing feature tests, and a live Composer advisory check. No hosted application, external database, production records, network perimeter, or hosting configuration was penetration tested. This is a bounded local assessment, not a security certification.

## Results

Four application weaknesses reproduced. Dependency audit also reports affected locked packages; advisory presence does not prove each vulnerability is reachable in this application. No application fixes or package upgrades were applied.

### 1. High: login throttling bypass through forwarded address spoofing

Locations: `bootstrap/app.php:17`, `app/Http/Middleware/LoginAttempts.php:15–16`.

The application trusts all proxies. Both login rate-limit keys incorporate the request IP derived from forwarded headers. The probe sends six failed logins with `X-Forwarded-For: 192.0.2.10`; the seventh is blocked with 429. Changing the header to `192.0.2.11` immediately allows another login attempt (302). Both the account and network budgets can therefore be rotated by header changes when the origin accepts client-controlled forwarding headers.

Impact: automated password guessing can evade the intended lockout. This does not bypass password verification. Production exposure depends on whether the hosting proxy overwrites forwarding headers and prevents direct origin access; that boundary was not tested.

Recommendation: trust only the actual proxy boundary, ensure the edge overwrites client forwarding headers, restrict origin access, and add an account-based guessing budget independent of the supplied IP. Test both employee and admin login paths behind the deployed proxy.

### 2. Medium: admin account editing bypasses password confirmation

Locations: `app/Http/Controllers/AccountController.php:101` and `validateAccount`; compare `AdminSettingsController::update`.

Using the same authenticated regular admin, an email change through `PUT /admin/settings` fails without `current_password`. Sending the change through `PUT /admin/accounts/{own_id}` succeeds without that confirmation and persists the new login email.

Impact: someone with a compromised or unattended admin session can change the account login identifier despite the dedicated settings page's reauthentication requirement. This probe did not demonstrate password disclosure or takeover of a super-admin account.

Recommendation: enforce reauthentication for identity changes across every write path. Route self-edits through the protected settings flow, or apply equivalent server-side checks in account management. Define and enforce which admin roles may edit peer admins.

### 3. Medium: owner password guessing endpoint lacks throttling

Locations: `routes/web.php:159`, `app/Http/Controllers/ShopManagementController.php:47`.

With an authenticated super-admin test session, 12 consecutive wrong `current_password` submissions to `PATCH /admin/manage/access/{employee_id}` all reach password validation and return 302 with a password error. No 429 or attempt lockout occurs. Source inspection shows no route throttle or controller limiter for this action.

Impact: a stolen owner session exposes a password verification oracle without an application attempt limit. Only 12 requests were sent; sustained load and denial of service were not tested. The existing global write lock serializes work but does not impose an attempt budget.

Recommendation: rate-limit all sensitive password-confirmation actions using a shared authenticated-user budget. Include access changes, backup restoration, and other owner password checks in the review. Require fresh authentication consistently.

### 4. Low: public password recovery reveals employee account existence

Location: `app/Http/Controllers/PasswordRecoveryController.php:18`.

A valid-format unknown email receives an explicit account-not-found validation error; an existing active employee email receives a success message and creates a recovery request. The probe confirms the difference without authentication.

Impact: an unauthenticated visitor can identify registered active employee emails. Existing rate limits slow enumeration but do not eliminate the disclosure. This does not itself reveal or reset a password.

Recommendation: return the same public message and response shape for known, unknown, inactive, and pending accounts. Process legitimate requests privately; retain notification and duplicate-request protections.

### 5. Dependency advisories: prioritize package updates

The live `composer audit --locked --format=json` check returned advisories for Laravel framework 13.26.1, league/commonmark 2.10.0, and Symfony http-foundation, http-kernel, mime, and routing 8.1.5. Full machine-readable evidence, including advisory links and affected ranges, is in `SECURITY-DEPENDENCY-AUDIT-2026-11-12.json`.

The highest reported advisory is critical: Laravel TokenGuard authentication bypass via non-string API credentials (CVE-2026-114509). This project's inspected routes use session authentication; a reachable TokenGuard exploit was not established. Other reports include header parsing denial of service, Markdown processing issues, debug-page XSS, and forwarded-header handling. Do not treat upstream severity as proof of application exploitability.

Recommendation: update affected packages together to compatible patched releases, run the advisory check again, and rerun the feature suite before deployment. Do not suppress advisories without documenting reachability and compensating controls.

## Evidence and verification

- `tests/Feature/PenetrationAssessmentTest.php`: four reproduction tests, 55 assertions, all passing. These tests intentionally assert vulnerable current behavior. After fixes, invert their expectations to secure behavior; a passing probe is not evidence of security.
- Full feature suite including probes: **206 tests, 4,064 assertions, all passing**, PHP 8.5.9 / PHPUnit 12.5.33.
- Composer advisory check: completed with exit code 1 because advisories were found. Raw evidence saved separately.
- Composer autoload files were regenerated locally with scripts disabled to enable test execution. No production data migration or seeding was run.

Source review also inspected route authorization, recovery approval, backup encryption and restore checks, image validation and storage, sales payment validation, raw SQL uses, and Blade/JavaScript output handling. No additional exploit was established in those inspected paths. PHPUnit normally disables CSRF verification; these request probes do not validate deployed CSRF behavior. Browser XSS execution, deployed cookies/TLS/security headers, public backup exposure, production database permissions, and infrastructure were not verified. Frontend dependency audit was not completed because this workspace has no npm lockfile.

Remediation principles align with [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html): reauthentication for sensitive identity changes, account-oriented throttling, and generic recovery responses.

Fix order: forwarding trust and login throttling; dependency updates; consistent reauthentication and password-check throttling; generic recovery responses. Reproduce fixes in isolation, then verify the real deployment boundary separately.
