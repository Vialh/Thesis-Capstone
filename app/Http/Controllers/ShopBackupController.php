<?php
namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Services\ShopBackup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ShopBackupController extends Controller
{
    public function index()
    {
        $copies = AdminAuditLog::where('action', 'backup_safety_copy')->latest('id')->limit(10)->get();
        $weeklyBackups = collect(Storage::disk('local')->files('shop-backups/weekly'))
            ->filter(fn ($path) => preg_match('/^camayo-weekly-\d{4}-\d{2}-\d{2}\.cmt$/', basename($path)))
            ->map(fn ($path) => ['name' => basename($path), 'created_at' => \Illuminate\Support\Carbon::createFromTimestamp(Storage::disk('local')->lastModified($path), 'Asia/Manila')])
            ->sortByDesc('name')->values();
        return view('admin.manage.backups', compact('copies', 'weeklyBackups'));
    }
    public function download(ShopBackup $backup)
    {
        $contents = $backup->export();
        AdminAuditLog::record('backup_downloaded', 'Shop backup', 'Downloaded an encrypted backup of shop data and product photos.');
        return response($contents)->header('Content-Type', 'application/octet-stream')
            ->header('Content-Disposition', 'attachment; filename="camayo-backup-'.now()->format('Y-m-d-His').'.cmt"')->header('Cache-Control', 'no-store, private');
    }
    public function review(Request $request, ShopBackup $backup)
    {
        $request->validate(['backup' => 'required|file|max:51200']);
        $contents = file_get_contents($request->file('backup')->getRealPath());
        $data = $backup->inspect($contents);
        $previewId = (string) Str::uuid();
        $path = 'restore-previews/'.$previewId.'.cmt';
        if (! Storage::disk('local')->put($path, $contents)) {
            throw ValidationException::withMessages(['backup' => 'Could not save the preview. Choose your backup again.']);
        }
        if ($old = $request->session()->get('restore_preview.path')) Storage::disk('local')->delete($old);
        $request->session()->put('restore_preview', ['id' => $previewId, 'path' => $path, 'hash' => hash('sha256', $contents), 'expires' => now()->addMinutes(15)->timestamp]);
        return $this->previewResponse($data, $previewId);
    }

    public function showReview(Request $request, ShopBackup $backup)
    {
        $preview = $request->session()->get('restore_preview');
        if (!isset($preview['id'], $preview['expires'], $preview['path'], $preview['hash'])
            || $preview['expires'] <= now()->timestamp || !Storage::disk('local')->exists($preview['path'])) {
            return redirect()->route('admin.manage.backups')->withErrors(['backup' => 'The review has expired. Choose your backup again.']);
        }
        $contents = Storage::disk('local')->get($preview['path']);
        if (!hash_equals($preview['hash'], hash('sha256', $contents))) {
            return redirect()->route('admin.manage.backups')->withErrors(['backup' => 'The backup file changed. Choose it again.']);
        }
        try {
            $data = $backup->inspect($contents);
        } catch (ValidationException $error) {
            return redirect()->route('admin.manage.backups')->withErrors($error->errors());
        }
        return $this->previewResponse($data, $preview['id']);
    }

    private function previewResponse(array $data, string $previewId)
    {
        $counts = collect($data['tables'])->map(fn ($rows) => count($rows));
        $createdAt = $data['created_at'];
        return response()->view('admin.manage.restore-review', compact('counts', 'createdAt', 'previewId'))->header('Cache-Control', 'no-store, private');
    }
    public function restore(Request $request, ShopBackup $backup)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $validator = Validator::make($request->all(), ['current_password' => 'required|current_password', 'confirm_restore' => 'accepted']);
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo(route('admin.manage.backups.review.show'));
        }
        $preview = $request->session()->get('restore_preview');
        if (! isset($preview['id']) || $request->input('preview_id') !== $preview['id']) {
            return redirect()->route('admin.manage.backups')
                ->withErrors(['backup' => 'This preview is no longer current. Choose and review the backup you want to restore.']);
        }
        if ($preview['expires'] <= now()->timestamp || ! Storage::disk('local')->exists($preview['path'])) {
            throw ValidationException::withMessages(['backup' => 'The review has expired. Choose your backup again.']);
        }
        $contents = Storage::disk('local')->get($preview['path']);
        if (! hash_equals($preview['hash'], hash('sha256', $contents))) throw ValidationException::withMessages(['backup' => 'The backup file changed. Choose it again.']);
        $data = $backup->inspect($contents);
        $token = (string) Str::uuid();
        $safetyPath = 'shop-backups/safety-'.$token.'.cmt';
        if (! Storage::disk('local')->put($safetyPath, $backup->export())) throw ValidationException::withMessages(['backup' => 'Could not save a safety copy. Your current shop data was kept.']);
        AdminAuditLog::record('backup_safety_copy', 'Before restore', 'Saved an automatic safety copy before restoring shop data.', ['token' => $token]);
        try {
            $backup->restore($data);
        } catch (\Throwable $error) {
            report($error);
            throw ValidationException::withMessages(['backup' => 'The restore could not be completed. Your current shop data was kept, and a safety copy was saved.']);
        }
        AdminAuditLog::record('backup_restored', 'Shop data', 'Restored shop data from backup dated '.$data['created_at'].'.', ['safety_copy' => $token]);
        Storage::disk('local')->delete($preview['path']);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login.admin')->with('success', 'Shop data restored. Your Super Admin account and current password were preserved. Sign in again.');
    }
    public function safety(string $token)
    {
        abort_unless(Str::isUuid($token), 404);
        $path = 'shop-backups/safety-'.$token.'.cmt';
        abort_unless(Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path, 'camayo-safety-backup.cmt', ['Cache-Control' => 'no-store, private']);
    }

    public function weekly(string $filename)
    {
        abort_unless(preg_match('/^camayo-weekly-\d{4}-\d{2}-\d{2}\.cmt$/', $filename), 404);
        $path = 'shop-backups/weekly/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path, $filename, ['Cache-Control' => 'no-store, private']);
    }
}
