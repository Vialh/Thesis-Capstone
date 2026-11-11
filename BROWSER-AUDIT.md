# Browser review — 11 November 2026

## Scope and environment

Used the actual application in an isolated local instance on port 8011 with a new SQLite database and synthetic Super Admin, Admin, and Employee accounts. The shop database on the normal instance was not changed. No application source was changed during this audit.

Reviewed the dashboard; product list, archive, create, edit and detail routes; material list, create, edit and history; order building and checkout summary; reports and print view; category list/create/detail/edit; stock history/in/out; account list/create/edit/archive; shop settings/access/password/backups; activity-history tabs; password-recovery list and request form; and the Super Admin PIN gate.

Opened product create/edit dialogs, archive confirmation (cancelled), dashboard material description, stock adjustment, bulk restock, nested Add New Item, account creation, access-change, notifications and account-menu pop-ups. Reviewed page headings and browser console output, and visually inspected representative screens/dialogs. This is not exhaustive coverage of every possible input or responsive breakpoint.

## Confirmed remaining issues

### 1. Stock Out loses the product selection after validation

Reproduction: select Browser Legacy Stock (10 available), enter quantity 11 and a remark, then submit. The request is safely rejected with “This adjustment exceeds available stock or the stock limit.” Quantity and remarks are retained, but Product returns to “Select Product.”

Location: resources/views/stock/out.blade.php, product option rendering. The analogous Stock In template also does not bind old product/quantity/remarks; its loss of values was identified in source, not separately reproduced in the browser.

Suggested correction: restore old product_id and other safe fields after validation, while retaining stock checks.

### 2. Reports clears rejected dates and uses internal field names

Reproduction: Date From 11 November 2026, Date To 1 November 2026, Apply Filters. The form rejects the reversed range, but both date fields become blank. The message reads “The to field must be a date after or equal to from.”

Locations: app/Http/Controllers/ReportController.php validation and resources/views/reports/index.blade.php date inputs.

Suggested correction: preserve rejected filter values in the controls and say “Date To must be on or after Date From.” Rejected values must not be applied to the report query.

Evidence: report-validation-browser-check.png.

### 3. Nested material form suggests an unsupported ink unit

Reproduction: Bulk Restock > + Add Item. The Stock unit placeholder suggests “e.g. sheet, meter, ml.” Enter category Inks, unit ml, a name and price. The request is rejected with “Ink stock and cost must be entered per liter.”

Locations: resources/views/partials/bulk-restock.blade.php and app/Http/Controllers/RawMaterialController.php ink-unit validation.

The rejection is correct. The guidance should use liter and explain the ink-specific requirement before submission. The entered values remain visible and the error appears inside the pop-up.

Evidence: material-unit-browser-check.png.

### 4. Password-recovery request time is eight hours behind Philippine time

A request created at approximately 10:06 PM Philippine time appeared as 2:06 PM in the recovery review table. config/app.php uses UTC, and this view formats created_at without converting it to Asia/Manila; activity history already converts timestamps.

Location: resources/views/admin/accounts/recovery.blade.php:16.

Suggested correction: convert the timestamp to Asia/Manila and make the timezone clear. The weekly-backup timestamp also lacks an explicit conversion in its view; no weekly backup timestamp was validated in this browser run.

Evidence: recovery-time-browser-check.png.

## Checks that worked

- All 35 initial administrator page URLs/variants reached normal content or an intentional redirect, without a page-load server error.
- Employee inventory/orders/reports loaded; management, account and Super Admin pages correctly displayed Access denied.
- Ordinary Admin could open permitted management pages and was denied Super Admin-only recovery/password/PIN pages.
- Missing product materials reopened the Add Product dialog with preserved name/price and an inline error.
- Duplicate account email reopened Add Account with preserved safe fields and inline validation.
- Wrong access-confirmation password was rejected; a repeat check reopened Change access and cleared the password.
- Excessive stock removal was blocked in the stock-adjustment dialog.
- Empty bulk delivery and invalid new material showed errors inside their pop-ups.
- Changing the synthetic product price after checkout prevented recording a stale sale, returned to Sales with a clear message, and preserved/repriced the draft.
- Order quantities and reseller totals matched when entered through keyboard controls; an initial automation fill did not trigger the change event and was excluded as an application defect.
- Recovery request validation and successful pending-request feedback worked in the isolated database.

## Observations needing further reproduction

One access-change attempt returned to the list without visibly reopening its validation pop-up; a second attempt behaved correctly. Background requests consume normal Laravel flash data, which is a possible cause, but the race was not established. Do not count this as a confirmed persistent failure.

One browser console entry reported an aborted native view transition during rapid navigation. It did not block the destination page; it was the same retained log entry across subsequent observations, not repeated independent errors.

## Not exercised

Successful password or PIN changes, PIN-unlocked settings, approval that issues a temporary password, actual backup restore, successful backup upload/review, download contents, completed payment recording, every successful CRUD branch, and all screen sizes. An idle pop-up was observed, but a complete timed expiry-and-recovery scenario was not established; no expiry result is claimed.

The earlier full suite passed 172 tests before this audit. This review made no application code changes, so that suite was not rerun merely to repeat it.

## Fix verification — 11 November 2026

All four confirmed findings above are now fixed. Stock Out retains the selected product, quantity and remarks after rejection; the analogous Stock In controls now retain safe inputs too. Reports retains rejected dates and other filter controls, while only validated values are used for report queries. Its reversed-range message is now “Date To must be on or after Date From.” The nested material form suggests liter and explains ink quantities/costs per liter. Recovery requests convert UTC timestamps to Asia/Manila and label them PHT.

Retested in a fresh isolated browser instance: removing 11 from 10 was rejected with all safe fields retained; reversed dates remained visible with the new message; ink in ml remained rejected while liter created a zero-stock sample material; a request at 18:06 UTC on 11 November displayed as 2:06 AM PHT on 12 November. No browser console errors were observed in this retest. No shop records were changed.

Full suite: 176 tests passed, 2,021 assertions. Both JavaScript regression scripts passed. Existing stock bounds, ink-unit validation and role restrictions remain enforced. Evidence: stock-validation-fixed.png, report-validation-fixed.png, recovery-time-fixed.png. The scope limitations in the original review still apply.
