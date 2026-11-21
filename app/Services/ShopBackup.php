<?php
namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShopBackup
{
    // Parents precede children. Sessions, app keys, queues, and cache are not shop data.
    private const TABLES = ['users', 'categories', 'raw_materials', 'products', 'printing_jobs', 'login_logs',
        'product_raw_material', 'raw_material_usages', 'restock_batches', 'raw_material_movements', 'stock_movements',
        'sales', 'product_activities', 'product_activity_reads', 'shop_settings', 'purchase_orders', 'purchase_order_events', 'purchase_order_items'];

    private const PURCHASE_ORDER_TABLES = ['purchase_orders', 'purchase_order_events', 'purchase_order_items'];
    private const SPECIFICATION_COLUMNS = [
        'products' => ['specifications'],
        'sales' => ['product_description', 'product_specifications'],
        'purchase_orders' => ['product_specifications'],
    ];

    private const ADDITIONAL_TABLES = ['notifications', 'password_recovery_requests'];

    private function schema(): array
    {
        $schema = [];
        foreach (self::TABLES as $table) {
            $columns = Schema::getColumnListing($table);
            sort($columns);
            $schema[$table] = $columns;
        }
        return $schema;
    }

    public function export(): string
    {
        $data = DB::transaction(function () {
            $tables = [];
            foreach (self::TABLES as $table) $tables[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
            $images = [];
            foreach (collect($tables['products'])->pluck('image')->filter()->unique() as $path) {
                if (! str_starts_with($path, 'products/') || str_contains($path, '..')) continue;
                $stored = DB::table('product_images')->where('path', $path)->value('contents');
                if ($stored !== null) $images[$path] = $stored;
                elseif (Storage::disk('public')->exists($path)) $images[$path] = base64_encode(Storage::disk('public')->get($path));
            }
            $additional = [];
            foreach (self::ADDITIONAL_TABLES as $table) {
                $columns = Schema::getColumnListing($table);
                sort($columns);
                $additional[$table] = ['columns' => $columns, 'rows' => DB::table($table)->get()->map(fn ($row) => (array) $row)->all()];
            }
            return ['format' => 'cmt-shop-v1', 'created_at' => now()->toIso8601String(), 'schema' => $this->schema(), 'additional_tables' => $additional,
                'tables' => $tables, 'images' => $images, 'audit_history' => DB::table('admin_audit_logs')->get()->map(fn ($row) => (array) $row)->all()];
        });
        $json = json_encode($data, JSON_THROW_ON_ERROR);
        if (strlen($json) > 40 * 1024 * 1024) throw ValidationException::withMessages(['backup' => 'This shop backup is too large for the in-app tool. Contact your support person for a full backup.']);
        return Crypt::encryptString(base64_encode(gzencode($json, 6)));
    }

    public function inspect(string $contents): array
    {
        try {
            $compressed = base64_decode(Crypt::decryptString($contents), true);
            $json = $compressed === false ? false : @gzdecode($compressed, 40 * 1024 * 1024 + 1);
            if ($json === false || strlen($json) > 40 * 1024 * 1024) throw new \RuntimeException();
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $schema = $this->schema();
            $percentageSchema = $schema;
            $percentageSchema['products'] = array_values(array_diff($schema['products'], ['markup_amount']));
            $preMarkupSchema = $percentageSchema;
            $preMarkupSchema['products'] = array_values(array_diff($percentageSchema['products'], ['markup_percentage']));
            $singleItemSchema = array_diff_key($preMarkupSchema, ['purchase_order_items' => true]);
            $preClassificationSchema = $singleItemSchema;
            foreach (['products', 'sales'] as $table) {
                $preClassificationSchema[$table] = array_values(array_diff($preMarkupSchema[$table], ['product_type']));
            }
            $preSpecificationSchema = $preClassificationSchema;
            foreach (self::SPECIFICATION_COLUMNS as $table => $columns) {
                $preSpecificationSchema[$table] = array_values(array_diff($preClassificationSchema[$table], $columns));
            }
            $previousSchema = array_diff_key($preSpecificationSchema, array_flip(self::PURCHASE_ORDER_TABLES));
            $legacySchema = $previousSchema;
            $legacySchema['products'] = array_values(array_diff($previousSchema['products'], ['purchase_cost']));
            $backupSchema = $data['schema'] ?? null;
            if (($data['format'] ?? null) !== 'cmt-shop-v1' || ! in_array($backupSchema, [$schema, $percentageSchema, $preMarkupSchema, $singleItemSchema, $preClassificationSchema, $preSpecificationSchema, $previousSchema, $legacySchema], true)) throw new \RuntimeException();
            if (array_keys($data['tables'] ?? []) !== array_keys($backupSchema)) throw new \RuntimeException();
            foreach ($data['tables'] as $table => $rows) {
                if (! is_array($rows)) throw new \RuntimeException();
                foreach ($rows as $row) {
                    $keys = array_keys($row); sort($keys);
                    if ($keys !== $data['schema'][$table]) throw new \RuntimeException();
                }
            }
            $data['convert_legacy_markups'] = $backupSchema === $percentageSchema;
            if ($backupSchema !== $schema) {
                $data['schema'] = $schema;
                $data['tables']['products'] = array_map(fn ($product) => $product + ['purchase_cost' => null, 'markup_percentage' => null, 'markup_amount' => null], $data['tables']['products']);
                $data['tables'] += array_fill_keys(self::PURCHASE_ORDER_TABLES, []);
                foreach (self::SPECIFICATION_COLUMNS as $table => $columns) {
                    $defaults = array_fill_keys($columns, null);
                    $data['tables'][$table] = array_map(fn ($row) => $row + $defaults, $data['tables'][$table]);
                }
                $data['tables']['products'] = array_map(fn ($row) => $row + ['product_type' => Product::inferLegacyType($row['name'])], $data['tables']['products']);
                $productTypes = array_column($data['tables']['products'], 'product_type', 'id');
                $data['tables']['sales'] = array_map(fn ($row) => $row + ['product_type' => filled($row['product_name'] ?? null)
                    ? Product::inferLegacyType($row['product_name']) : ($productTypes[$row['product_id']] ?? 'product')], $data['tables']['sales']);
            }
            foreach ($data['images'] ?? [] as $path => $image) {
                if (! str_starts_with($path, 'products/') || str_contains($path, '..') || base64_decode($image, true) === false) throw new \RuntimeException();
            }
            if (isset($data['additional_tables'])) {
                if (! is_array($data['additional_tables']) || array_keys($data['additional_tables']) !== self::ADDITIONAL_TABLES) throw new \RuntimeException();
                foreach ($data['additional_tables'] as $table => $snapshot) {
                    $columns = Schema::getColumnListing($table);
                    sort($columns);
                    if (($snapshot['columns'] ?? null) !== $columns || ! is_array($snapshot['rows'] ?? null)) throw new \RuntimeException();
                    foreach ($snapshot['rows'] as $row) {
                        if (! is_array($row)) throw new \RuntimeException();
                        $keys = array_keys($row);
                        sort($keys);
                        if ($keys !== $columns) throw new \RuntimeException();
                    }
                }
            }
        } catch (\Throwable $error) {
            throw ValidationException::withMessages(['backup' => 'Choose a valid backup created by this installation and version of your shop system. The file may be damaged or belong to another installation.']);
        }

        if (collect($data['tables']['users'])->where('role', 'super_admin')->count() > 1) {
            throw ValidationException::withMessages(['backup' => 'This backup contains multiple Super Admin accounts. Only one Super Admin is allowed.']);
        }
        $this->validateOwner($data['tables']['users']);
        $activeAdmins = collect($data['tables']['users'])->filter(fn ($user) =>
            in_array($user['role'], ['admin', 'super_admin'], true) && $user['status'] === 'active' && ! $user['archived_at']);
        $signInAccounts = $activeAdmins->where('role', 'super_admin');
        if ($signInAccounts->isEmpty()) {
            $signInAccounts = $activeAdmins;
        }
        if (! $signInAccounts->contains(fn ($user) => ! $user['must_change_password'])) {
            throw ValidationException::withMessages(['backup' => 'This backup needs an active administrator with a regular password so you can sign in after restoring.']);
        }

        return $data;
    }

    public function restore(array $data): void
    {
        $this->validateOwner($data['tables']['users']);
        // Backups retain password hashes without the recovery records that enforce expiry and one-time use.
        foreach ($data['tables']['users'] as &$user) {
            if ($user['must_change_password']) {
                $user['password'] = Hash::make(Str::random(64));
            }
        }
        unset($user);

        $written = [];
        try {
            $folder = 'products/restored-'.Str::uuid();
            $paths = [];
            foreach ($data['images'] ?? [] as $old => $image) {
                $extension = strtolower(pathinfo($old, PATHINFO_EXTENSION));
                if (! in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) $extension = 'bin';
                $new = $folder.'/'.hash('sha256', $old).'.'.$extension;
                if (! Storage::disk('public')->put($new, base64_decode($image, true))) throw new \RuntimeException('Photo restore failed.');
                $written[] = $new;
                $paths[$old] = $new;
            }
            foreach ($data['tables']['products'] as &$product) {
                if (isset($paths[$product['image'] ?? ''])) $product['image'] = $paths[$product['image']];
            }
            unset($product);
            DB::transaction(function () use ($data, $paths) {
                // Restore shop data without deleting, replacing, or rolling back the owner's credentials.
                $owner = DB::table('users')->where('role', 'super_admin')->lockForUpdate()->first();
                $this->validateOwner($data['tables']['users']);
                foreach (self::ADDITIONAL_TABLES as $table) DB::table($table)->delete();
                DB::table('product_images')->delete();
                foreach ($data['images'] ?? [] as $old => $image) {
                    $bytes = base64_decode($image, true);
                    $mime = @getimagesizefromstring($bytes)['mime'] ?? null;
                    if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                        ProductImageStore::save($paths[$old], $bytes);
                    }
                }
                foreach (array_reverse(self::TABLES) as $table) {
                    $query = DB::table($table);
                    if ($table === 'users' && $owner) $query->where('id', '!=', $owner->id);
                    $query->delete();
                }
                foreach (self::TABLES as $table) {
                    $rows = $data['tables'][$table];
                    if ($table === 'users' && $owner) $rows = array_values(array_filter($rows, fn ($row) => (string) $row['id'] !== (string) $owner->id));
                    foreach (array_chunk($rows, 100) as $batch) DB::table($table)->insert($batch);
                }
                foreach ($data['additional_tables'] ?? [] as $table => $snapshot) {
                    foreach (array_chunk($snapshot['rows'], 100) as $batch) DB::table($table)->insert($batch);
                }
                // Keep the current audit trail, and recover any missing older audit entries.
                foreach ($data['audit_history'] ?? [] as $row) {
                    if (! DB::table('admin_audit_logs')->where('id', $row['id'])->exists()) DB::table('admin_audit_logs')->insert($row);
                }
                // Mark all existing authenticated sessions as stale, including file-backed sessions.
                if ($data['convert_legacy_markups'] ?? false) {
                    app(ProductPricing::class)->convertLegacyMarkups();
                }
                DB::table('shop_settings')->updateOrInsert(['key' => 'session_epoch'], ['value' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
                DB::table('users')->update(['remember_token' => null]);
                if (config('session.driver') === 'database') DB::table(config('session.table', 'sessions'))->delete();
            });
        } catch (\Throwable $error) {
            foreach ($written as $path) Storage::disk('public')->delete($path);
            throw $error;
        }
    }

    private function validateOwner(array $users): void
    {
        $owners = collect($users)->where('role', 'super_admin');
        if ($owners->count() !== 1 || $owners->first()['status'] !== 'active' || $owners->first()['archived_at'] !== null) {
            throw ValidationException::withMessages(['backup' => 'The backup must contain exactly one active, unarchived Super Admin.']);
        }
        $current = DB::table('users')->where('role', 'super_admin')->first();
        if ($current && (string) $owners->first()['id'] !== (string) $current->id) {
            throw ValidationException::withMessages(['backup' => 'This backup would replace the current Super Admin. Choose a backup with the same owner account.']);
        }
        if ($current && collect($users)->contains(fn ($row) => (string) $row['id'] !== (string) $current->id &&
            (in_array($row['email'], [$current->email, $current->username], true) || in_array($row['username'], [$current->email, $current->username], true)))) {
            throw ValidationException::withMessages(['backup' => 'An account in this backup conflicts with the current Super Admin login.']);
        }
    }
}
