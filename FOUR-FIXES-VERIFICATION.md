# Four review fixes — November 12, 2026

All four issues from `PROJECT-REVIEW-2026-11-12.md` are resolved.

## Changes

1. Product create/update now use a shared decoder validation rule after the existing image/MIME/2 MB checks. Truncated PNGs and bad PNG CRCs are rejected with an explanation; decoding warnings also reject the upload. Dimension checks cap decoded input at 16 megapixels and 8,192 pixels per side before decoding. Failed updates preserve the saved photo, including when removal was checked. Valid JPG, PNG and WebP files remain supported.
2. The separate Edit Product page has a labeled file picker, multipart form encoding, format/size guidance, and inline upload errors. Leaving the picker blank preserves the existing photo; a selected replacement takes priority over removal.
3. Notification timestamps, dashboard recent-sale dates, product archive dates, and account creation/archive dates display in Asia/Manila. Stored timestamps remain UTC. Midnight-boundary regression tests cover the affected views.
4. The restock success link includes `inventory=materials&tab=restocking` and opens the delivery history directly.

## Validation

- Full isolated PHP suite: **201 passed, 3,961 assertions**.
- All four JavaScript suites passed: account-header, request-errors, workspace-refresh, product-images.
- New regression tests cover corrupt image creation/replacement, old-photo preservation, file-size rejection, the separate edit form and inline errors, valid JPEG/PNG/WebP uploads, excessive decoded dimensions, and Philippine dates around midnight.
- Three pre-existing successful-upload fixtures contained a CRC-damaged PNG. They were replaced with an actually decodable PNG; the damaged version is now an explicit rejection case.
- Composer validation and formatting checks passed; no package versions changed.
- Isolated browser verified notification/recent-sale/account/product-archive dates; the separate Edit Product image picker and multipart form; and a completed bulk restock followed through its success link to the correct Restocking History tab and delivery record.
- Upload submissions were tested through the isolated HTTP feature tests, not through browser file selection. No credentials were changed in the browser.

## Isolation and protections

The browser site used `127.0.0.1:8012` with separate SQLite data, application key, cookie, sessions, cache, compiled views, logs, and private/public storage under `storage/framework/four-fixes-review`. Assertions checked those paths. The final disposable state contained two accounts, one delivery, and 110 sheets. The test server, database, and temporary files were removed after verification. The live shop database, photos, backups, and credentials were not used or modified.

Authentication, role checks, CSRF, five-minute login throttling, PIN gates, recovery confirmation, backup safeguards, and duplicate-write protections remain in place and their regression tests pass. The pre-existing dirty nested `capstone` repository was left untouched. These changes have not been committed or pushed.

## Runtime requirement

GD is now a declared Composer requirement. The already installed GD extension was enabled in `C:/php/php.ini`; no shop records were changed. Restart any already-running PHP/web-server processes to load it and clear old opcode state. Other installations must enable GD with JPEG, PNG and WebP support too. Uploads fail closed with a friendly message if the decoder is unavailable. The isolated browser server was started with fresh execution state (`opcache.enable=0`) after enabling GD.

Decoding uses PHP's documented [imagecreatefromstring](https://www.php.net/manual/en/function.imagecreatefromstring.php). Legacy stored images and backup compatibility were retained.

Screenshots: `four-fixes-philippine-dates.png`, `four-fixes-edit-image.png`, `four-fixes-restock-link.png`.
