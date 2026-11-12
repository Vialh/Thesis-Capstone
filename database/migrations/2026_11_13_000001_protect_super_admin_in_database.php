<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $driver = DB::getDriverName();
        if (!in_array($driver, ['sqlite', 'mysql', 'mariadb', 'pgsql'], true)) {
            throw new RuntimeException('Super Admin database protection requires SQLite, MySQL/MariaDB, or PostgreSQL.');
        }
        $owners = DB::table('users')->where('role', 'super_admin')->get();
        if ($owners->count() > 1 || $owners->contains(fn ($owner) => $owner->status !== 'active' || $owner->archived_at !== null)) {
            throw new RuntimeException('Resolve duplicate or inactive Super Admin accounts before installing owner protection. No accounts were changed.');
        }
        Schema::create('super_admin_guard', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('user_id')->unique();
        });
        if ($owners->isNotEmpty()) DB::table('super_admin_guard')->insert(['id' => 1, 'user_id' => $owners->first()->id]);

        if ($driver === 'sqlite') {
            DB::unprepared("CREATE TRIGGER protect_owner_insert BEFORE INSERT ON users BEGIN
                SELECT CASE WHEN EXISTS (SELECT 1 FROM users WHERE role = 'super_admin' AND (NEW.role = 'super_admin' OR NEW.id = id OR NEW.email = email OR NEW.username = username)) THEN RAISE(ABORT, 'Super Admin cannot be replaced or duplicated') END;
                SELECT CASE WHEN NEW.role = 'super_admin' AND (NEW.status <> 'active' OR NEW.archived_at IS NOT NULL) THEN RAISE(ABORT, 'Super Admin must remain active') END;
            END");
            // Auto-generated SQLite IDs are assigned after BEFORE INSERT triggers.
            DB::unprepared("CREATE TRIGGER protect_owner_insert_id AFTER INSERT ON users WHEN NEW.role = 'super_admin' BEGIN
                INSERT INTO super_admin_guard (id, user_id) VALUES (1, NEW.id);
            END");
            DB::unprepared("CREATE TRIGGER protect_owner_update BEFORE UPDATE ON users BEGIN
                SELECT CASE WHEN EXISTS (SELECT 1 FROM users WHERE role = 'super_admin' AND id <> OLD.id AND (NEW.id = id OR NEW.email = email OR NEW.username = username)) THEN RAISE(ABORT, 'Super Admin cannot be replaced') END;
                SELECT CASE WHEN OLD.role <> 'super_admin' AND NEW.role = 'super_admin' THEN RAISE(ABORT, 'Accounts cannot be promoted to Super Admin') END;
                SELECT CASE WHEN OLD.role = 'super_admin' AND (NEW.id <> OLD.id OR NEW.role <> 'super_admin' OR NEW.status <> 'active' OR NEW.archived_at IS NOT NULL) THEN RAISE(ABORT, 'Super Admin access is protected') END;
            END");
            DB::unprepared("CREATE TRIGGER protect_owner_delete BEFORE DELETE ON users WHEN OLD.role = 'super_admin' BEGIN
                SELECT RAISE(ABORT, 'Super Admin cannot be deleted');
            END");
        } elseif ($driver === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE FUNCTION protect_super_admin() RETURNS trigger AS $$
                BEGIN
                    IF TG_OP = 'DELETE' THEN
                        IF OLD.role = 'super_admin' THEN
                            RAISE EXCEPTION 'Super Admin cannot be deleted';
                        END IF;
                        RETURN OLD;
                    END IF;
                    IF TG_OP = 'UPDATE' THEN
                        IF OLD.role <> 'super_admin' AND NEW.role = 'super_admin' THEN
                            RAISE EXCEPTION 'Accounts cannot be promoted to Super Admin';
                        END IF;
                        IF OLD.role = 'super_admin' AND (
                            NEW.id IS DISTINCT FROM OLD.id OR
                            NEW.role IS DISTINCT FROM 'super_admin' OR
                            NEW.status IS DISTINCT FROM 'active' OR NEW.archived_at IS NOT NULL
                        ) THEN
                            RAISE EXCEPTION 'Super Admin access is protected';
                        END IF;
                    END IF;
                    IF TG_OP = 'INSERT' AND NEW.role = 'super_admin' THEN
                        IF NEW.status IS DISTINCT FROM 'active' OR NEW.archived_at IS NOT NULL THEN
                            RAISE EXCEPTION 'Super Admin must remain active';
                        END IF;
                        INSERT INTO super_admin_guard (id, user_id) VALUES (1, NEW.id);
                    END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER protect_owner_write BEFORE INSERT OR UPDATE OR DELETE ON users
                FOR EACH ROW EXECUTE FUNCTION protect_super_admin();
                SQL);
        } else {
            DB::unprepared("CREATE TRIGGER protect_owner_insert AFTER INSERT ON users FOR EACH ROW BEGIN
                IF NEW.role = 'super_admin' THEN
                    IF BINARY NEW.role <> BINARY 'super_admin' OR BINARY NEW.status <> BINARY 'active' OR NEW.archived_at IS NOT NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Super Admin must remain active'; END IF;
                    IF (SELECT COUNT(*) FROM users WHERE role = 'super_admin') > 1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only one Super Admin is allowed'; END IF;
                    INSERT INTO super_admin_guard (id, user_id) VALUES (1, NEW.id);
                END IF;
            END");
            DB::unprepared("CREATE TRIGGER protect_owner_update BEFORE UPDATE ON users FOR EACH ROW BEGIN
                IF OLD.role <> 'super_admin' AND NEW.role = 'super_admin' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounts cannot be promoted to Super Admin'; END IF;
                IF OLD.role = 'super_admin' AND (NEW.id <> OLD.id OR BINARY NEW.role <> BINARY 'super_admin' OR BINARY NEW.status <> BINARY 'active' OR NEW.archived_at IS NOT NULL) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Super Admin access is protected'; END IF;
            END");
            DB::unprepared("CREATE TRIGGER protect_owner_delete BEFORE DELETE ON users FOR EACH ROW BEGIN
                IF OLD.role = 'super_admin' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Super Admin cannot be deleted'; END IF;
            END");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS protect_owner_write ON users');
            DB::unprepared('DROP FUNCTION IF EXISTS protect_super_admin()');
            Schema::dropIfExists('super_admin_guard');
            return;
        }
        foreach (['protect_owner_insert', 'protect_owner_insert_id', 'protect_owner_update', 'protect_owner_delete'] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
        Schema::dropIfExists('super_admin_guard');
    }
};
