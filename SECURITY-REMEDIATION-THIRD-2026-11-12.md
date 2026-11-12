# Third security remediation — 12 November 2026

The password-reset session weakness, bcrypt input-length mismatch, and large reseller-order calculation defect have been fixed locally. The final complete suite passed: **260 tests / 4,648 assertions**, PHP 8.5.9 / PHPUnit 12.5.33.

## Password reset and session revocation

Password recovery approval, managed-account password replacement, first-login password changes, admin settings, super-admin settings, and the Manage Shop password route now use persistent per-account session revocation. This works independently of the session driver. Database sessions are also deleted using the configured session connection and table; remember tokens rotate and old sign-in records are closed.

When a user confirms a password change in their own current session, that session receives the new marker and is regenerated; other sessions are revoked. A managed reset/recovery approval does not retain the target account's old sessions. The prior archive/reactivation revocation remains in force.

Real-cookie tests verify direct reset and recovery for file and database sessions. Recovery is completed by a separate legitimate session, which remains usable; the original pre-recovery cookie is rejected. Additional tests cover two concurrent sessions under each driver for all three self-service admin/owner password routes: the current session remains usable and the other cookie is rejected.

## Bcrypt password input limits

The shared policy now checks the actual input byte length before saving passwords. Under bcrypt it rejects input longer than 72 bytes, including multibyte passwords with fewer than 72 characters. The same input check applies at sign-in, preventing acceptance of an appended suffix beyond the supported limit. Null characters are rejected before hashing. The existing strength and confirmation requirements remain in force; optional password changes remain optional.

Regression tests verify that overlength ASCII, overlength multibyte input and null-containing input do not change the stored hash. Exactly 72-byte ASCII and multibyte passwords can be saved and used to sign in; altered or overlength attempts fail.

**Existing-password limitation:** Stored bcrypt hashes cannot reveal whether their original input exceeded 72 bytes. New validation prevents future truncated passwords, but cannot reconstruct or retroactively repair such a hash. Any account known to have used an overlength password should have that password reset to a supported value. Its full overlength input is now rejected at sign-in. No existing account passwords were bulk-reset, and no production account records were inspected or modified.

## Safe reseller-order calculations

Order calculations now use exact integer arithmetic for large intermediate products, discount rounding and proportional allocation. The already-installed `brick/math` 0.18.0 library is declared as a direct dependency; no package versions changed. Existing largest-remainder allocation preserves the exact order total without negative sale lines.

Checkout, payment review and recording validate monetary bounds before saving or consuming inventory:

- Net order total: at most **PHP 99,999,999.99**, matching the sale amount field and cash input limit.
- Gross subtotal: at most **PHP 9,999,999,999.99**; larger orders receive a validation message directing the user to split the order.
- Oversized quantity/price products are checked before conversion to native integers. Invalid discounts are rejected.

The original PHP 100,000,000 gross reseller order now records correctly at **PHP 85,000,000** after a 15% discount. A 100% discount also succeeds. A large multi-line order with a one-cent rounding component records exactly **PHP 93,500,000.01**, with nonnegative lines and the correct stock deduction. Replaying the completed payment does not duplicate the sale or stock change.

Unsupported totals are rejected both at checkout and when a saved cart is rechecked at payment, leaving sales and stock unchanged. A price/quantity product beyond the native integer range also produces validation feedback instead of an arithmetic exception.

## Final verification

- Complete PHPUnit suite: **260 tests / 4,648 assertions passed**, 22.798 seconds.
- Focused security and notification checks also passed before the full run.
- All three original finding probes now assert corrected behavior. Previous penetration regressions remain in the complete suite.
- The notification-isolation test now signs users out/in separately rather than switching authenticated identities inside another user's session.
- `composer validate --no-check-publish`: passed.
- `composer audit --locked --format=json`: exit code 0, no advisories or abandoned packages. Evidence: `SECURITY-DEPENDENCY-AUDIT-THIRD-FIXED-2026-11-12.json`.
- `git diff --check`: passed; Git emitted only an informational line-ending normalization warning.

Tests used an isolated in-memory database and fake file-session storage. No schema migrations or live shop-data changes were performed. The changes are local and have not been deployed; hosted infrastructure and frontend dependencies were not retested in this remediation pass.
