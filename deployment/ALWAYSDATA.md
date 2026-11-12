# alwaysdata deployment

Use a separate new database for the first online installation. Do not import local employee/shop data without deciding to do so explicitly.

## Hosting settings

- Website and command-line PHP: 8.5 recommended. Current composer.lock requires at least 8.4.1 for production packages.
- Website type: PHP. Address: the account's assigned alwaysdata.net address.
- Document root: /home/ACCOUNT/www/capstone/public (never the project root).
- Enable HTTPS redirect. Disable public HTTP response caching for this authenticated application.
- Set `TRUSTED_PROXIES` to the hosting provider's actual proxy IP addresses or CIDRs, separated by commas, only when using a reverse proxy. Leave it empty for direct serving. The application no longer trusts every forwarding source. The proxy must overwrite client forwarding headers, and direct origin access must be restricted. Verify generated HTTPS links and client IP detection after deployment; do not restore wildcard trust to fix a hosting configuration issue.
- Database: MariaDB. Copy the exact hostname, database name and username from the dashboard. Port 3306.

## Initial installation (remote SSH terminal)

Clone the intended repository into ~/www/capstone. Do not use the Laravel auto-installer; it creates a different application.

```sh
cd ~/www/capstone
php -v
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
cp deployment/alwaysdata.env.example .env
chmod 600 .env
```

Edit .env ON THE SERVER and replace every placeholder. Do not paste credentials into chat or commit .env. Keep the app unavailable to visitors until configuration and initial account creation are complete.

```sh
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan app:create-owner
php artisan optimize
```

The owner password is entered privately, validated, and hashed. No seeded default login is needed. Do not run DatabaseSeeder or demo seeders against the online application.

Only generate APP_KEY once for this fresh installation. Save it securely; changing it breaks encrypted backups and other encrypted data. Local encrypted shop backups do not automatically transfer to an installation with another key.

Use normal account-owned write permissions for storage/ and bootstrap/cache/. Never use chmod 777.

Production pages use the existing public/css and public/js assets. If enabling any Vite-based pages, build with npm ci and npm run build and deploy public/build (do not run the Vite development server on the host).

## Checks before release

- Employee and owner sign-in, logout, password setup, private notifications and recovery.
- Product upload and image display, including after redeployment.
- Sales, duplicate-payment protection, inventory, bulk restock and reports.
- Backups include all required current tables and files; verify a restoration on a separate test copy.
- .env and repository files are not served. No public previews or local recovery files.
- /up is healthy. Debug is disabled. Staff-only pages reject unauthorized visitors.
- Online and localhost databases remain separate; there is no automatic synchronization.

## Updates

After backing up the online database, pull the intended main branch, install locked production dependencies, run pending migrations and optimize. Do not generate a new key or overwrite .env on updates. Preserve storage/app/public across deployments.
