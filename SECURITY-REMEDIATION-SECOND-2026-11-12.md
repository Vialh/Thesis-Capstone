# Second security remediation — 12 November 2026

Both findings from the second local assessment are fixed. The complete test suite passes: **237 tests and 4,353 assertions**, PHP 8.5.9 / PHPUnit 12.5.33.

## Session revocation after account archiving

Both the archive endpoint and changing account status to inactive now revoke the target account's sessions inside the account update transaction:

- Rotate a persistent per-account session marker, stored in the existing `shop_settings` table. Successful sign-in saves the current marker in the session; authenticated requests must still match it. Reactivation preserves the new marker, so an earlier cookie cannot become valid again.
- Delete the target user's database sessions when that driver is configured, using its configured connection and table.
- Rotate the remember token and close the account's open sign-in history entries.

`AccountSessions` contains the revocation logic, `AuthController` records the marker at sign-in, and `EnsureActiveAccount` rejects stale sessions. The marker handles sessions outside the database as well; the regression suite directly verifies file sessions and database sessions. No schema migration is required. Accounts that have never had their sessions revoked retain compatibility with existing sessions through the initial marker.

Real-cookie tests verify four scenarios: archive button and status form, each with database and file sessions. Each test signs in employee and admin as separate simulated clients, archives/reactivates the employee without using the employee cookie during inactivity, confirms the old cookie is rejected, then confirms fresh credentials and a new cookie work. The admin session remains usable, and the employee's previous sign-in record is closed.

## Consistent password validation

`PasswordPolicy` now supplies the existing application's requirements in one place: 8–255 characters, at least one uppercase letter, one number and one symbol, plus confirmation. It is used by:

- Account management password replacements.
- Admin settings and super-admin settings.
- The owner password-change endpoint under Manage Shop.
- First-login password changes.
- Initial owner creation.

Optional password changes remain optional. Existing permission checks and current-password confirmation remain in force. Updated forms explain the requirements. Passwords are not changed when validation fails.

The original weak-password finding probe now verifies rejection of weak choices, preservation of the existing hash, acceptance of a valid replacement and successful subsequent sign-in. Additional tests cover missing character requirements, too-short and too-long passwords on both owner password routes, followed by a valid replacement. Existing onboarding, owner creation, settings, recovery and account-management tests continue to pass.

## Verification and scope

- Focused account/security suite: **52 tests / 707 assertions passed** before the additional owner-password cases were added.
- Final complete suite including those cases: **237 tests / 4,353 assertions passed** in 26.054 seconds.
- `git diff --check`: passed.
- All previous penetration regression checks remain in the full suite. Neither of the second assessment's finding probes continues to assert vulnerable behavior.

Tests used isolated data, including an in-memory database and fake session storage. No production records were migrated or modified. No packages changed during this remediation; the prior clean dependency audit remains the most recent advisory check. Changes are local and have not been deployed to the hosted application. Browser layout and hosted infrastructure were not tested in this pass.
