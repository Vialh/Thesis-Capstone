# Security fixes and verification — 12 November 2026

All four reproduced application weaknesses were fixed in the local project. Compatible PHP package updates clear all 13 previously reported advisories. These changes have not been deployed to a hosted site.

## Changes

- **Forwarding trust and login lockouts:** Removed wildcard proxy trust. `config/trustedproxy.php` now reads an explicit comma-separated `TRUSTED_PROXIES` list, empty by default. Login account limits no longer include the client IP, so a change of network address cannot reset an account's budget. Attempts are counted before controller validation, including malformed submissions. Successful authentication clears the account counter. The network submission budget remains in place.
- **Account identity changes:** Account management now requires the acting administrator's current password before changing an email or setting a password. This closes the alternate route around the dedicated settings page's password check, and applies to managed accounts as well as self-edits. The edit form includes the confirmation field. Account email validation also prevents collisions with another account's username. Existing role restrictions remain in force.
- **Password verification throttling:** A shared authenticated-user limit allows six password-confirmation submissions per five minutes across actions and sessions, independent of client IP. It covers requests that supply `current_password`, including access changes, backup restores, PIN reset/setup, account editing, recovery review, and password changes. Missing passwords still fail controller validation and cannot serve as password guesses. A seventh submission is blocked with a retry interval. Successful submissions also count toward this shared budget.
- **Recovery privacy:** Unknown, inactive, pending, and active employee emails receive the same public recovery message. Only eligible employee requests are created, and pending requests neither duplicate records nor send duplicate notifications. Invalid email formats still receive input-validation feedback.

## Dependency updates

| Package | Before | After |
| --- | --- | --- |
| laravel/framework | 13.26.1 | 13.42.0 |
| laravel/prompts (required dependency) | 0.3.23 | 0.3.27 |
| league/commonmark | 2.10.0 | 2.10.7 |
| symfony/http-foundation | 8.1.5 | 8.1.11 |
| symfony/http-kernel | 8.1.5 | 8.1.11 |
| symfony/mime | 8.1.5 | 8.1.10 |
| symfony/routing | 8.1.5 | 8.1.11 |

Updates were limited to the affected packages and necessary dependencies, with scripts disabled. No database migrations, shop-data restoration, or seeding were run.

## Final verification

- Complete PHPUnit suite: **209 tests, 4,078 assertions passed** on PHP 8.5.9 / PHPUnit 12.5.33, using the isolated in-memory database.
- Security regressions verify forwarded-address rotation cannot evade lockouts, genuine configured proxies preserve HTTPS/client IP detection, untrusted forwarded host/scheme headers are ignored, recovery responses are uniform, sensitive-action limits are shared and expire, and email changes fail without the correct password but succeed with it.
- Existing recovery tests still check notification recipients and duplicate suppression. The owner password-edit test now supplies the required confirmation.
- `composer audit --locked --format=json`: **no advisories, no abandoned packages**, exit code 0. Evidence: `SECURITY-DEPENDENCY-AUDIT-AFTER-2026-11-12.json`.
- Composer manifest validation, installed-platform requirements, and `git diff --check`: passed.

## Deployment requirement

Before deploying behind a reverse proxy, configure `TRUSTED_PROXIES` with the actual hosting proxy IPs/CIDRs. The proxy must overwrite client forwarding headers and the origin must reject direct bypass access. Verify generated HTTPS links and client IP detection on the host. Direct serving uses an empty list. Rebuild the deployment's configuration cache after setting the environment, and install the committed lockfile on the host. See `deployment/ALWAYSDATA.md`.

Hosted TLS, proxy settings, browser behavior, network infrastructure, and frontend dependencies were not assessed by this rerun. A clean PHP advisory result is time-specific and does not certify the entire application.

Implementation follows Laravel's [trusted proxy guidance](https://laravel.com/framework/docs/13.x/requests#configuring-trusted-proxies) and the authentication principles in the original assessment's [OWASP reference](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
