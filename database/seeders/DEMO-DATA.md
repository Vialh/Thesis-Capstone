# Demo database data

To preview removal of the marked demo dataset, run `php artisan demo:remove`.
To remove it, run `php artisan demo:remove --execute`. The command saves an
encrypted local recovery snapshot first, removes demo-dependent history and
material links, and checks that non-demo accounts, inventory, and sales remain.
Shared categories are preserved. Products linked to removed demo materials
must have their real materials configured before use.

For a smaller sample, run `php artisan db:seed --class=SmallDemoDataSeeder`.
This creates up to 10 demo accounts (001–002 admins and 003–010 employees),
35 raw materials, and 30 products with material links and opening stock history.
Accounts use `demo_user_001@example.test` through `demo_user_010@example.test`
and the initial password `DemoPrint2026!`, with a required password change.
Existing records, including existing demo accounts and their roles, are preserved.

Run from the Capstone project directory:

```sh
php artisan db:seed --class=DemoDataSeeder
```

Requires an already migrated database and APP_ENV=local or testing.

Creates 5,000 core records: 100 users, 2,450 products, and 2,450 raw materials. Also creates 2,450 product/material links and opening stock movements for nonzero material balances. Products cover business cards, flyers, tarpaulins, stickers, and photo/certificate/art prints. Materials include paper, banner media, adhesive films, ink, and laminating supplies, with healthy, low, and zero stock examples.

Demo accounts: demo_user_001 through demo_user_100. Password: DemoPrint2026! Accounts 001–010 are administrators; 011–100 are employees. All must change their password on first login. Email addresses use example.test.

Records are clearly marked with DEMO identifiers. Rerunning preserves existing sample records, stock edits, passwords, and other database records. This seeder is intentionally separate from DatabaseSeeder.
