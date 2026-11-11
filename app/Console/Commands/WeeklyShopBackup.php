<?php

namespace App\Console\Commands;

use App\Models\AdminAuditLog;
use App\Services\ShopBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WeeklyShopBackup extends Command
{
    protected $signature = 'app:backup-weekly';

    protected $description = 'Save one encrypted shop backup per week, including a missed scheduled backup';

    public function handle(ShopBackup $backup): int
    {
        $period = now('Asia/Manila')->startOfWeek(0)->setTime(2, 0);
        if ($period->isFuture()) $period->subWeek();
        $path = 'shop-backups/weekly/camayo-weekly-'.$period->format('Y-m-d').'.cmt';
        $disk = Storage::disk('local');
        $temporary = $path.'.'.Str::uuid().'.tmp';

        try {
            $created = Cache::lock('shop-data-write', 600)->block(10, function () use ($backup, $disk, $path, $temporary) {
                if ($disk->exists($path)) return false;

                $contents = $backup->export();
                $backup->inspect($contents);
                if (! $disk->put($temporary, $contents)) throw new \RuntimeException('Could not write the weekly backup.');
                if (! hash_equals(hash('sha256', $contents), hash('sha256', $disk->get($temporary)))) {
                    throw new \RuntimeException('Weekly backup verification failed.');
                }
                if (! $disk->move($temporary, $path)) throw new \RuntimeException('Could not finish saving the weekly backup.');

                AdminAuditLog::record('backup_weekly_created', 'Weekly shop backup', 'Saved a verified encrypted weekly backup.', ['path' => $path]);
                return true;
            });
        } catch (\Throwable $error) {
            $disk->delete($temporary);
            report($error);
            $this->error('Weekly backup failed. Check storage/logs/laravel.log for details.');
            return self::FAILURE;
        }

        $this->info($created ? 'Weekly backup saved: '.$path : 'A backup already exists for this week.');
        return self::SUCCESS;
    }
}
