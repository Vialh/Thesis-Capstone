# Isolated project review — November 12, 2026

Follow-up: all four confirmed issues below have now been fixed and retested. See `FOUR-FIXES-VERIFICATION.md` for the final results. The original audit findings are retained below as history.

Reviewed commit `d24145b` without changing application code or security settings.

## Results

- Existing PHP suite: **197 passed, 3,904 assertions**.
- JavaScript checks: account-header, request-errors, workspace-refresh, and product-images all passed.
- Two temporary diagnostic checks confirmed the image defects below using SQLite memory and fake storage. These checks documented existing defects, rather than asserting the desired behavior; they were removed after the review.
- Browser review covered the workspace, management pages, report tabs/print view, account settings, recovery, and PIN pages as Super Admin, Admin, and Employee.

## Confirmed remaining issues

| Priority | Issue | Evidence and effect | Suggested correction |
| --- | --- | --- | --- |
| Medium | Corrupt image upload accepted | A PNG truncated to its first 33 bytes passed product creation, was stored, and was served with HTTP 200. Header inspection identifies a PNG but does not prove the complete image is usable. The fallback hides a broken image; it does not reject the corrupt upload. `ProductController.php:73,169`, `ProductImageStore.php:11`. | Validate image integrity with an appropriate decoder, retaining MIME, extension, size, authentication, and validation protections. |
| Medium | Separate Edit Product page cannot replace a photo | Browser `/products/1/edit` contained zero file inputs; its form also lacks multipart encoding. The inventory Edit pop-up does have a replacement control. `resources/views/products/edit.blade.php:7`. | Give the separate edit page the same supported upload/validation behavior as the pop-up. |
| Low | Several dates display UTC instead of Philippine time | During this review at about 1:42–1:48 AM PHT on Nov 12, notifications showed Nov 11 at 5:42 PM; newly created accounts, a just-archived product, and a recent sale also showed Nov 11. Recovery and report history correctly showed Nov 12 PHT. Sources: `partials/account-header.blade.php:35`, `partials/dashboard-content.blade.php:87`, `products/archived.blade.php:20`, `admin/accounts/index.blade.php:39`, `admin/accounts/archived.blade.php:23`. | Convert display timestamps consistently to Asia/Manila while keeping stored timestamps consistent. |
| Low | Restock success link opens the wrong report tab | After delivery `DEL-20261112-000001`, “View restocking report” navigated to `/reports?inventory=materials`, whose active section was Recent Stock Movements. The actual delivery history is under `tab=restocking`. `public/js/bulk-restock.js:148`. | Include `tab=restocking` in the success link. |

## Browser coverage

Page loading: dashboard; active/archived products, create and separate edit; raw-material list/create/edit/history; Orders and Sale Summary; report movement/sales/purchases/restocking tabs and print view; category list/create/detail/edit; stock history/in/out; Manage Shop/settings/access/password/backups/review; account list/create/edit/archive; activity history tabs; recovery review; Super Admin PIN gate/reset/settings; Admin Settings; employee and admin sign-in; employee recovery request.

Interaction checks:

- Add Product without materials: rejected, pop-up reopened, safe values preserved, inline error visible.
- Edit Product: successful disposable description update; existing linked material retained.
- Product archive and restore: confirmation dialogs and successful round trip.
- Missing product photo: placeholder displayed in inventory, edit preview, and Orders.
- Adjust Stock: 100 → 105 sheets, success feedback and history link.
- Bulk Restock: empty submission showed an inline explanation; nested Add New Item form opened; review showed 105 → 115 sheets and ₱20 cost; confirmation saved one delivery.
- Sale: two flyers at ₱20 each recorded once for ₱40; materials reduced 115 → 113. Keyboard input verified quantity updates. Simple automation `fill()` did not reliably trigger the number field's change handler, so keyboard input was used to distinguish automation behavior from app behavior.
- Add Account duplicate email: rejected inside the reopened pop-up; safe fields retained.
- Change access with incorrect password: rejected with pop-up error; employee role unchanged.
- Admin Settings with incorrect password: rejected; password field cleared.
- Recovery unknown email: clear rejection. Known disposable employee: request created. Ordinary Admin received notification and could follow Review recovery requests. Incorrect review password: error visible both in summary and beside the field; request stayed pending.
- PIN unlock: wrong PIN rejected and cleared; existing test PIN unlocked settings. No new passwords or PINs entered in the browser.
- Notifications: confirmed successful Mark all as read cleared the unread indicator. Automated JavaScript checks additionally covered failed, redirected, and disconnected responses preserving unread state.
- Missing weekly backup: styled Backup unavailable response with navigation back. Missing/expired review: returned to backups with an explanation.
- Invalid report date range: clear error; rejected dates remained in the form.
- Category and raw-material creation: saved only in disposable database.
- Employee could load shared workspace pages and was denied account management, backups, recovery review, Admin Settings, and Super Admin settings. Ordinary Admin was denied Super Admin settings/password management.
- Seven failed employee sign-in submissions: first six rejected, seventh remained on form with a remaining-wait countdown (297 seconds elapsed from first failure) and disabled Sign in. Automated time-travel checks verify the full 300-second limit and release.

The browser captured two view-transition InvalidStateError messages during rapid sign-in navigation; no failed sign-in, broken page, or loss of function accompanied them. Not classified as a confirmed application defect.

## Isolation and limits

Browser server: `127.0.0.1:8011`, with an explicit disposable SQLite database, separate application key, cookie, file sessions, cache, compiled views, logs, private files, and public files under `storage/framework/review-20261112`. Config and database assertions verified isolation. Static application assets were reused; `/storage` was not served from the live public storage link. Mail used the array driver. The test server and disposable files were removed afterward.

Final isolated database checks: one ₱40 sale, one delivery, material quantity 113, three original disposable accounts, employee role unchanged, recovery pending. Both Admin and Super Admin received the recovery notification.

Backup restore, password replacement, PIN reset/change, session expiry, CSRF/error handling, throttles, duplicate-write protections, and rejection paths were exercised by the existing isolated automated tests. The browser inspected the relevant forms and selected negative paths; it did not change credentials or upload files. This review does not claim every possible input or browser/device combination is error-free.

No live shop data, images, backups, or credentials were modified. The pre-existing dirty nested `capstone` repository was left alone. No fixes or pushes were performed in this audit.

Screenshots: `review-isolated-restock.png`, `review-login-countdown.png`, `review-notification-date.png`.
