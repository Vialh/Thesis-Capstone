<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RemoveDemoData extends Command
{
    protected $signature = 'demo:remove {--execute : Remove identified demo records after saving an encrypted recovery snapshot}';
    protected $description = 'Preview or remove the explicitly marked demo dataset while preserving other records';

    public function handle(): int
    {
        return Cache::lock('shop-data-write', 120)->block(10, function () {
            return DB::transaction(function () {
                $users = DB::table('users')->where('role', '!=', 'super_admin')->lockForUpdate()->get(['id', 'username', 'email'])->filter(fn ($u) => preg_match('/^demo_user_(?:00[1-9]|0[1-9][0-9]|100)$/', $u->username ?? '') && $u->email === $u->username.'@example.test');
                $userIds = $users->pluck('id')->all();
                $productIds = DB::table('products')->where('name', 'like', '[DEMO-PR-%')->get(['id', 'name'])->filter(fn ($p) => preg_match('/^\[DEMO-PR-\d{4}\] /', $p->name))->pluck('id')->all();
                $materialIds = DB::table('raw_materials')->where('name', 'like', '[DEMO-RM-%')->get(['id', 'name'])->filter(fn ($m) => preg_match('/^\[DEMO-RM-\d{4}\] /', $m->name))->pluck('id')->all();
                $counts = ['users' => count($userIds), 'products' => count($productIds), 'raw_materials' => count($materialIds)];
                $this->line(json_encode(['identified_demo_records' => $counts]));
                if (! array_sum($counts)) { $this->info('No marked demo records remain.'); return self::SUCCESS; }

                $batchIds = DB::table('raw_material_movements')->whereIn('raw_material_id', $materialIds)->whereNotNull('restock_batch_id')->distinct()->pluck('restock_batch_id')->all();
                if (DB::table('raw_material_movements')->whereIn('restock_batch_id', $batchIds)->whereNotIn('raw_material_id', $materialIds)->exists()) {
                    $this->error('A delivery mixes demo and real materials. No records were changed; review that delivery before cleanup.');
                    return self::FAILURE;
                }
                $affectedProducts = DB::table('products')->whereNotIn('id', $productIds)->whereIn('id', DB::table('product_raw_material')->whereIn('raw_material_id', $materialIds)->select('product_id'))->pluck('id')->all();
                $this->line(json_encode(['real_products_with_demo_material_links' => $affectedProducts,
                    'demo_sales' => DB::table('sales')->whereIn('product_id', $productIds)->count(), 'demo_deliveries' => count($batchIds)]));
                if (! $this->option('execute')) { $this->info('Preview only. Use --execute to remove this dataset.'); return self::SUCCESS; }
                if (! DB::table('users')->whereNotIn('id', $userIds)->where('role', 'admin')->where('status', 'active')->whereNull('archived_at')->exists()) {
                    $this->error('Cleanup would leave no active non-demo administrator. No changes made.'); return self::FAILURE;
                }

                $before = [];
                foreach (['users' => $userIds, 'products' => $productIds, 'raw_materials' => $materialIds] as $table => $ids) $before[$table] = DB::table($table)->whereNotIn('id', $ids)->count();
                $before['sales'] = DB::table('sales')->whereNotIn('product_id', $productIds)->count();

                // Encrypted, local-only snapshot includes all tables, including recovery and notification records.
                $tables = [];
                foreach (Schema::getTables(Schema::getCurrentSchemaName()) as $tableInfo) {
                    $table = $tableInfo['name'];
                    if (in_array($table, ['cache', 'cache_locks'], true)) continue;
                    $tables[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
                }
                $path = 'demo-cleanup/'.now()->format('Ymd-His').'-'.Str::random(8).'.json.enc';
                $snapshot = Crypt::encryptString(json_encode(['format' => 'demo-cleanup-recovery-v1', 'created_at' => now()->toIso8601String(), 'identified' => $counts, 'tables' => $tables], JSON_THROW_ON_ERROR));
                if (! Storage::disk('local')->put($path, $snapshot)) throw new \RuntimeException('Could not save the recovery snapshot. No demo records removed.');
                if (Storage::disk('local')->get($path) !== $snapshot) throw new \RuntimeException('Recovery snapshot verification failed. No demo records removed.');
                unset($snapshot, $tables);

                $removed = [];
                $removed['sales'] = DB::table('sales')->whereIn('product_id', $productIds)->delete();
                $removed['stock_movements'] = DB::table('stock_movements')->whereIn('product_id', $productIds)->delete();
                $removed['raw_material_usages'] = DB::table('raw_material_usages')->whereIn('raw_material_id', $materialIds)->delete();
                $removed['raw_material_movements'] = DB::table('raw_material_movements')->whereIn('raw_material_id', $materialIds)->delete();
                $removed['restock_batches'] = DB::table('restock_batches')->whereIn('id', $batchIds)->delete();
                $removed['material_links'] = DB::table('product_raw_material')->whereIn('product_id', $productIds)->orWhereIn('raw_material_id', $materialIds)->delete();
                $activityIds = DB::table('product_activities')->whereIn('product_id', $productIds)->orWhereIn('raw_material_id', $materialIds)->orWhere('product_name', 'like', '[DEMO-PR-%')->orWhere('product_name', 'like', '[DEMO-RM-%')->pluck('id')->all();
                DB::table('product_activity_reads')->whereIn('product_activity_id', $activityIds)->delete();
                $removed['product_activities'] = DB::table('product_activities')->whereIn('id', $activityIds)->delete();
                $removed['admin_audit_logs'] = DB::table('admin_audit_logs')->where('subject', 'like', '[DEMO-PR-%')->orWhere('subject', 'like', '[DEMO-RM-%')->orWhereIn('subject', $users->pluck('email')->all())->delete();
                $removed['notifications'] = DB::table('notifications')->where('notifiable_type', (new User)->getMorphClass())->whereIn('notifiable_id', $userIds)->delete();
                DB::table('password_reset_tokens')->whereIn('email', $users->pluck('email')->all())->delete();
                DB::table('password_recovery_requests')->whereIn('user_id', $userIds)->delete();
                DB::table('sessions')->whereIn('user_id', $userIds)->delete();
                $removed['login_logs'] = DB::table('login_logs')->whereIn('user_id', $userIds)->delete();
                $removed['products'] = DB::table('products')->whereIn('id', $productIds)->delete();
                $removed['raw_materials'] = DB::table('raw_materials')->whereIn('id', $materialIds)->delete();
                $removed['users'] = DB::table('users')->whereIn('id', $userIds)->delete();
                foreach (['users', 'products', 'raw_materials', 'sales'] as $table) {
                    if (DB::table($table)->count() !== $before[$table]) throw new \RuntimeException('Preservation verification failed for '.$table.'. Cleanup rolled back.');
                }
                $this->info(json_encode(['removed' => $removed, 'preserved' => $before, 'products_needing_material_setup' => $affectedProducts, 'recovery_snapshot' => Storage::disk('local')->path($path)]));
                return self::SUCCESS;
            });
        });
    }
}
