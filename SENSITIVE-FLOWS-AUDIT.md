# Isolated backup, recovery and PIN test report

11 November 2026. No application behavior was changed during this audit. A new regression test file was added.

## Isolation

The browser instance used a new SQLite database, synthetic accounts, a separate encryption key, separate session/cache/log/view directories, and separate local/public file storage under storage/framework/sensitive-flow-review. The normal shop database, accounts, photos and backup directories were not used by that instance. Mail used the in-memory array transport. A disposable encrypted backup was downloaded for inspection. The browser test instance and its disposable data were removed after verification.

The automated tests used SQLite in memory, array sessions/cache/mail, and fake file storage for backup tests. All credential-changing steps were exercised through those tests. Browser interaction used existing test credentials for sign-in, PIN unlock and confirmation; it did not set a new password or PIN.

## Automated results

35 tests passed, 449 assertions. Includes existing ShopManagementTest, PasswordRecoveryTest, SuperAdminSettingsTest and WeeklyShopBackupTest, plus new BackupRestoreSafetyTest.

Covered:
- Encrypted download and inspection; invalid-file rejection; restore of records and product-photo bytes; safety-copy creation; preservation of audit history; invalidation of current sessions; stale-preview rejection; weekly backup creation, scheduling and download permissions.
- Additional expired-preview, modified-preview-file, wrong-password and unchecked-confirmation tests verify that current data remains intact and no restore or safety-copy audit entry is created on denial.
- Recovery eligibility, pending-request duplicates, approval/rejection, role/password checks, one-use temporary passwords, expiry, forced password change, old-password rejection, notifications and restored temporary-password invalidation.
- PIN setup, six-digit/matching values, current-password validation, unlock/relock, five-minute unlock expiry, attempt limits, PIN change, forgotten-PIN reset and role restrictions.
- Additional test proves a changed PIN invalidates an existing unlock with the old PIN hash.

## Browser results

Passed:
- Downloaded a real encrypted test backup and inspected it successfully with the isolated encryption key; the plaintext product name was absent from the downloaded bytes.
- Invalid .cmt file was rejected with a useful message.
- A valid backup displayed counts, timestamp, explicit replacement warning and confirmation controls without changing the test data.
- Wrong restore password did not change product name/stock or create a safety copy; however the browser recovery path is broken (see finding 1).
- Successfully restored the disposable baseline. Product name and stock returned to the baseline values, restored photo bytes matched exactly, the photo used a new restored path, and a restore audit entry was recorded.
- The safety copy decrypted successfully and contained the product/stock state from immediately before restore. Its download link appeared after signing in again.
- Incorrect PIN showed “The PIN is incorrect.” Existing correct PIN unlocked the settings. Lock Settings prevented direct access to the edit screen. Forgot PIN displayed the expected password/reset controls. Six failed unlock attempts displayed a wait message (approximately 282 seconds remaining).
- Recovery rejection with the correct current password completed and displayed a success message. Database inspection confirmed that the employee password was unchanged.

## Confirmed remaining browser issues

### 1. Incorrect restore password ends at 405 Action unavailable

Steps: upload/review a valid backup, check the replacement confirmation, enter an incorrect current password, submit Restore this backup.

The restore is correctly denied, but validation redirects back to /admin/manage/backups/review. Only POST is registered at that address, so the redirected GET displays 405 instead of the password error and usable review form. The password error subsequently appeared on an unrelated page. No test data was restored.

Locations: app/Http/Controllers/ShopBackupController.php restore validation and the POST-only review route in routes/web.php. The same recovery-path risk applies to other validation failures after arriving from the review screen.

Recommended next change: provide a safe GET review screen for the current validated session preview, or redirect failures to an explicitly supported recovery page with clear guidance. Preserve expiry/hash/password/role checks.

Evidence: backup-restore-validation-error.png.

### 2. Successful restore sends Admin accounts to Employee sign-in

Restore correctly logs the current user out and says “Sign in using an Admin account from the backup,” but redirects to /login, headed Employee sign in. AuthController restricts that form to employee-role accounts. The page provides no Admin sign-in link. Navigating manually to /login/admin allowed the restored Super Admin account to sign in.

Location: app/Http/Controllers/ShopBackupController.php success redirect to route('login').

Recommended next change: redirect to route('login.admin') after successful restore, retaining session invalidation.

Evidence: backup-restored-login-browser-check.png. The safety-copy result is shown in backup-safety-copy-browser-check.png.

## Additional observation

Two wrong-password recovery-review attempts left the request Pending but showed no visible validation message after returning to the review list. Correct-password rejection then succeeded. This is consistent with the earlier intermittent missing-feedback observation, but the root cause was not established. Server validation is covered by automated tests; a session/background-request interaction needs investigation before treating the UI behavior as resolved.

Native view-transition abort messages occurred during navigation. They did not prevent pages loading; they are separate from the two confirmed recovery-navigation defects.

## Limits

Successful recovery approval/forced password change and PIN setup/change/reset were completed in automated tests, not manually through browser forms. Weekly scheduling and expired/tampered preview scenarios were simulated in tests rather than waiting for real time. No real shop backup was uploaded, restored or downloaded.

## Fix verification — 11 November 2026

The two confirmed backup navigation defects and disappearing recovery-validation feedback are now fixed.

- Added an authenticated GET backup-review return route that rechecks the session preview, expiry, stored-file hash and backup contents. Wrong confirmation passwords return to this usable review form with the error and an empty password field. Password, Super Admin, explicit confirmation, hash/expiry and safety-copy checks remain enforced.
- Successful restores now redirect to Admin sign-in while preserving logout/session invalidation.
- A deterministic regression reproduced the disappearing recovery errors when a credentialed session heartbeat arrived between the rejected submission and redirected page. Background requests now preserve flash feedback, and same-session requests use session locking to prevent concurrent session writes from overwriting one another. Normal navigation still consumes feedback. Recovery errors also appear beside the corresponding request, and passwords are never retained in old input.
- The encrypted one-time recovery password survives heartbeat/catalog requests and is still displayed only once on normal navigation; this is covered by a regression test.

Browser retest used fresh disposable SQLite data and separate encryption key, local/public storage, session/cache/log directories and array mail. Three consecutive wrong recovery passwords showed the correct inline error and cleared the password. Wrong restore password returned to the review form instead of 405. Database checks confirmed denied restore/recovery did not change records/passwords or create restore/safety audit entries. A subsequent valid restore returned to Admin sign-in, restored the baseline data, saved the preceding data in the safety copy, and recorded the restore audit entry. No live shop records were used or changed.

Full suite: 183 tests passed, 2,091 assertions. Both JavaScript regression scripts passed. New checks cover feedback surviving credentialed background requests, one-time password visibility, backup-review expiry/hash/permissions, and corrected restore redirect behavior. Disposable test data was removed and the temporary server was stopped after verification. Regression tests remain in the project.

Evidence: recovery-feedback-fixed.png, backup-review-feedback-fixed.png, backup-admin-signin-fixed.png.
