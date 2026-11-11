# Project error audit

Reviewed 11 November 2026. Scope: routes, exception setup, controllers, request middleware, browser request handlers, existing tests, and application logs. No application behavior was changed. This is a source audit, not a guarantee that every runtime failure has been discovered.

## Confirmed findings

1. **429 replaces forms with a generic error page.** Seven endpoints use numeric throttle middleware with no custom response: POST /login (6/minute), POST /login/admin (6/minute), POST /change-password (6/minute), POST /forgot-password (5/minute), POST /admin/password-recovery/{recovery} (6/minute), POST /super-admin/settings/reset-pin (5/5 minutes), PUT /super-admin/settings/pin (5/5 minutes). The request after the allowance is exhausted is rejected before the controller. The screenshot is consistent with this behavior after a login submission; GET /login itself has no route throttle. See routes/web.php:24–63 and bootstrap/app.php:39. Keep protection, but show a useful wait message and retry time on the form.

2. **Unrelated forms consume the same rate-limit allowance.** All seven routes omit a throttle key prefix. Laravel's numeric limiter keys guests by route domain plus IP, and signed-in users by user ID; the URL is absent. Consequently employee login, admin login, and forgot-password share a guest counter. Password changes, recovery reviews, PIN resets and PIN changes share a signed-in counter. A first request to a five-minute PIN limiter can also establish the decay window used by the one-minute forms. See vendor/laravel/framework/src/Illuminate/Routing/Middleware/ThrottleRequests.php:98,224. Use separate named limiters per operation.

3. **Login protection counts all submissions and combines people behind one IP.** Middleware consumes attempts before checking credentials, including invalid form data and successful login submissions, and AuthController does not clear the guest counter after success. Multiple staff using the same shop network can exhaust each other's login allowance. See routes/web.php:24,28 and app/Http/Controllers/AuthController.php:26. Use an account-and-IP failure counter with a separate broader abuse limit.

4. **No custom HTML error pages or exception recovery.** resources/views/errors is absent; bootstrap/app.php only configures sensitive input flashing. Expected HTTP errors therefore use framework responses: 403 for denied access, 404 for missing records/files, 419 for expired CSRF tokens, 405 for wrong methods, 429 for throttling, 503 for the shop write-lock timeout, and 500 for unhandled failures. With debugging enabled some failures show diagnostic pages instead. These statuses are not all defects; the missing guidance and recovery controls are the common usability gap. Avoid automatically retrying stock, sales, or restore submissions.

5. **Any slow write can produce a shop-wide 503 for other submissions.** ShopDataProtection wraps every unsafe web request in the same cache lock and waits ten seconds. This includes login, logout, activity heartbeat, notifications and inventory changes, not only restore operations. Another request holding the lock longer than ten seconds causes a 503. See app/Http/Middleware/ShopDataProtection.php:24–30. The intended restore protection needs a contention policy that avoids blocking unrelated routine requests.

6. **Session-lock timeouts lack a dedicated handler.** Checkout, payment (including GET), backup review and backup restore use block(120,10). If a prior same-session request holds its lock for more than ten seconds, StartSession can throw LockTimeoutException before reaching the web route middleware. The project's ShopDataProtection catch does not cover this earlier failure. Without a renderer this can become a server-error response. See routes/web.php:99–103,161–162 and bootstrap/app.php. Add a controlled busy response with safe recovery instructions.

7. **Some browser requests hide the real failure or silently retain stale data.** stock-adjustments.js:145–160 assumes JSON and replaces most HTTP errors with a generic save message; a 401 is not routed to login and its login_url is ignored. bulk-restock.js:17–19 parses JSON before checking status, so HTML error pages produce parsing errors. workspace-refresh.js:32–33 silently returns for errors and redirects, leaving old content displayed. The idle-session script does handle 401/419, but does not provide centralized handling for these other requests. Handle status and content type consistently, and show stale-data/re-authentication guidance.

## Historical errors found in storage/logs/laravel.log

These occurred in past runs and are NOT evidence they still occur:

- Database unavailable: MySQL connection refused/socket access denied; earlier SQL Server connection timeout.
- Missing tables: sessions-related connection failures, cache (SQL Server), products, product_raw_material, product_images, product_activities, password_recovery_requests.
- Missing columns: username, archived_at, category_id, material_cost.
- Migration conflicts: duplicate name/username/description columns; raw_material_usages already exists.
- Missing controller/classes/methods: admin middleware, AuthController, HomeController, Hash import, ProductController::index, StockMovementController::createIn.
- Missing route: reports.pdf.
- Missing views: admin.dashboard, products.create, stock.movements, stock.out, yourview; undefined categories variable.
- PHP/Blade syntax errors and duplicate StockMovementController declaration.
- bootstrap cache rename access denied and headers already sent.

Several older code errors visibly have corresponding current definitions, so they must not be presented as current bugs solely from the log.

## Verification limits

The existing PHPUnit suite could not start: both artisan test and direct PHPUnit report that vendor/autoload.php cannot be opened as the bootstrap script, although PHP resolves the file and artisan starts. Therefore no passing or failing test count is claimed. The live database was not migrated, restored, or modified. Authenticated browser journeys and live contention scenarios were not executed. Further runtime testing is necessary before claiming exhaustive coverage.
