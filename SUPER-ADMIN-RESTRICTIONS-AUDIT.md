# Super Admin restrictions — remediation verified November 13, 2026

All three bypasses from the targeted review have been closed for supported application operations.

## Backup restore

Backup inspection and the restore service itself require exactly one active, unarchived Super Admin. When an owner already exists, its ID must match the backup owner. Restore retains the current owner row instead of deleting and reinserting it, preserving the current password, email, username, settings PIN, and other owner settings. Backups with a conflicting account login are rejected. The owner is rechecked under the restore transaction's account lock.

Historical backups with no owner, multiple owners, an inactive/archived owner, or a different owner ID are now rejected. Other shop data and ordinary accounts remain restorable. A fresh installation with no owner can restore a valid single-owner backup.

## Demo cleanup

Demo-user discovery explicitly excludes Super Admins and locks eligible account rows. An owner with demo-style identifiers is preserved; ordinary marked demo accounts are still removed. Database deletion protection provides a second guard.

## Internal account operations

Model callbacks reject additional owner creation and promotion, as well as deletion, demotion, deactivation, archival, and ID changes of the existing owner. A new database migration adds SQLite and MySQL/MariaDB triggers plus a single owner-slot table. These guards also cover raw query-builder writes, bulk changes, quiet model operations, concurrent owner inserts, case changes that would invalidate application role checks, and SQLite replacement statements that can bypass delete callbacks.

The migration refuses duplicate/inactive existing owners rather than changing their accounts. The guard table is internal and is intentionally not imported from backups. The local MySQL migration was applied successfully after checking that exactly one active owner existed.

## Verification

- Full automated suite: **279 passed, 4,898 assertions**.
- Additional targeted replacement-statement tests after final SQLite hardening: **5 passed, 56 assertions**.
- Seven direct MySQL probes, all blocked: demotion, role case change, deactivation, archival, deletion, duplicate insert, and duplicate insert with IGNORE. All ran inside a rolled-back transaction; the owner row was verified unchanged.
- Former bypass reproductions in `tests/Feature/SuperAdminBypassAuditTest.php` now assert rejection or preservation.
- Updated older test fixtures to create one active owner initially instead of constructing states that the restrictions now forbid.

## Operational boundary and local environment note

The database rules must be installed on each deployment using the new migration. Supported databases for this migration are SQLite and MySQL/MariaDB. Application protection cannot stop an administrator who has permission to drop triggers/tables, truncate protected tables, or replace the database itself; production database permissions must restrict those operations.

The local database has an existing missing `product_images` table, which prevented the normal shop backup exporter from running during the installation check. This fix did not alter that table. A separate encrypted snapshot of the local database's actual tables was saved under private `shop-backups` storage. Backup behavior was verified against fully migrated isolated test databases.
