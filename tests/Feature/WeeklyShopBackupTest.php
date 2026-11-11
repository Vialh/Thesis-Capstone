<?php

namespace Tests\Feature;

use App\Models\PasswordRecoveryRequest;
use App\Models\User;
use App\Services\ShopBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WeeklyShopBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_backup_is_encrypted_restorable_and_created_once_per_period(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-15 02:00:00', 'Asia/Manila'));

        $this->artisan('app:backup-weekly')->assertSuccessful();
        $path = 'shop-backups/weekly/camayo-weekly-2026-11-15.cmt';
        $contents = Storage::disk('local')->get($path);
        $data = app(ShopBackup::class)->inspect($contents);
        $this->assertCount(1, $data['tables']['users']);
        $this->assertStringNotContainsString('cmt-shop-v1', $contents);

        $this->artisan('app:backup-weekly')->assertSuccessful();
        $this->assertSame($contents, Storage::disk('local')->get($path));
        $this->assertDatabaseCount('admin_audit_logs', 1);

        $this->travel(1)->weeks();
        $this->artisan('app:backup-weekly')->assertSuccessful();
        $this->assertCount(2, Storage::disk('local')->files('shop-backups/weekly'));
        app(ShopBackup::class)->restore($data);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_missed_sunday_run_catches_up_and_next_period_starts_at_two_am(): void
    {
        Storage::fake('local');
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-15 01:59:00', 'Asia/Manila'));
        $this->artisan('app:backup-weekly')->assertSuccessful();
        Storage::disk('local')->assertExists('shop-backups/weekly/camayo-weekly-2026-11-08.cmt');
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-18 12:00:00', 'Asia/Manila'));
        $this->artisan('app:backup-weekly')->assertSuccessful();
        Storage::disk('local')->assertExists('shop-backups/weekly/camayo-weekly-2026-11-15.cmt');
    }

    public function test_notifications_and_recovery_history_are_restored_and_old_backups_still_work(): void
    {
        Storage::fake('public');
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        PasswordRecoveryRequest::create(['user_id' => $employee->id]);
        DB::table('notifications')->insert(['id' => (string) \Illuminate\Support\Str::uuid(), 'type' => 'Example', 'notifiable_type' => User::class, 'notifiable_id' => $employee->id, 'data' => '{}']);
        $backup = app(ShopBackup::class);
        $data = $backup->inspect($backup->export());
        DB::table('notifications')->delete();
        DB::table('password_recovery_requests')->delete();
        $backup->restore($data);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('password_recovery_requests', 1);

        unset($data['additional_tables']);
        $oldContents = Crypt::encryptString(base64_encode(gzencode(json_encode($data, JSON_THROW_ON_ERROR))));
        $backup->restore($backup->inspect($oldContents));
        $this->assertDatabaseCount('users', 2);
    }

    public function test_failed_backup_is_not_marked_successful_or_left_as_a_partial_file(): void
    {
        Storage::fake('local');
        $this->mock(ShopBackup::class, fn ($mock) => $mock->shouldReceive('export')->once()->andThrow(new \RuntimeException('Export failed')));
        $this->artisan('app:backup-weekly')->assertFailed();
        $this->assertSame([], Storage::disk('local')->allFiles('shop-backups/weekly'));
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_only_admins_can_list_and_download_weekly_backups(): void
    {
        Storage::fake('local');
        $name = 'camayo-weekly-2026-11-15.cmt';
        Storage::disk('local')->put('shop-backups/weekly/'.$name, 'encrypted backup');
        $this->get('/admin/manage/backups/weekly/'.$name)->assertRedirect('/login');
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($employee)->get('/admin/manage/backups/weekly/'.$name)->assertForbidden();
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $this->actingAs($admin)->get('/admin/manage/backups')->assertOk()->assertSee('Weekly backups');
        $this->get('/admin/manage/backups/weekly/'.$name)->assertDownload($name);
        $this->get('/admin/manage/backups/weekly/not-a-backup.cmt')->assertNotFound();
    }
}
