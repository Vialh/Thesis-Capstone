<?php
namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\ShopSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShopManagementController extends Controller
{
    public function index()
    {
        $settings = ShopSettings::get();
        $adminCount = User::where('role', 'admin')->where('status', 'active')->whereNull('archived_at')->count();
        $employeeCount = User::where('role', 'employee')->where('status', 'active')->whereNull('archived_at')->count();
        $lastBackup = AdminAuditLog::whereIn('action', ['backup_downloaded', 'backup_safety_copy'])->latest('id')->first();
        return view('admin.manage.index', compact('settings', 'adminCount', 'employeeCount', 'lastBackup'));
    }
    public function settings()
    {
        return view('admin.manage.settings', ['settings' => ShopSettings::get()]);
    }
    public function updateSettings(Request $request)
    {
        $values = $request->validate([
            'reseller_discount' => ['bail', 'required', 'regex:/\A[0-9]+(?:\.[0-9]{1,2})?\z/', 'numeric', 'gt:1', 'max:100', 'decimal:0,2'],
        ], [
            'reseller_discount.required' => 'Enter a reseller discount greater than 1% and no more than 100%.',
            'reseller_discount.regex' => 'Enter numbers only, with up to two decimal places.',
            'reseller_discount.gt' => 'The reseller discount must be greater than 1%.',
            'reseller_discount.max' => 'The reseller discount must not exceed 100%.',
        ]);
        DB::transaction(function () use ($values) {
            $before = ShopSettings::get();
            ShopSettings::save(array_replace($before, $values));
            AdminAuditLog::record('settings_updated', 'Reseller discount', 'Updated the reseller discount from '.$before['reseller_discount'].'% to '.$values['reseller_discount'].'%.', ['before' => $before['reseller_discount'], 'after' => $values['reseller_discount']]);
        });
        return back()->with('success', 'Sales discount saved.');
    }
    public function access(Request $request)
    {
        return redirect()->route('admin.accounts.index', $request->only('search', 'page'));
    }
    public function updateAccess(Request $request, User $user)
    {
        abort_if($user->isSuperAdmin(), 404);
        abort_unless($request->user()->isSuperAdmin(), 403);
        $values = $request->validate([
            'role' => 'required|in:super_admin,admin,employee',
            'current_password' => 'required|current_password',
        ]);
        DB::transaction(function () use ($values, $user) {
            // Lock administrators in a stable order so two changes cannot remove the last Admin.
            $admins = User::whereIn('role', ['admin', 'super_admin'])->where('status', 'active')->whereNull('archived_at')->orderBy('id')->lockForUpdate()->get();
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($target->isSuperAdmin(), 404);
            abort_unless($target->status === 'active' && ! $target->archived_at, 404);
            if ($target->role === 'admin' && $values['role'] !== 'admin' && $admins->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'Keep at least one active Admin so someone can manage the shop.']);
            }
            if ($target->id === auth()->id() && $values['role'] !== 'admin') {
                throw ValidationException::withMessages(['role' => 'Ask another Admin to change your access. This keeps you from locking yourself out.']);
            }
            if ($target->isSuperAdmin() && $values['role'] !== 'super_admin' && ($target->id === auth()->id() || $admins->where('role', 'super_admin')->count() <= 1)) {
                throw ValidationException::withMessages(['role' => 'Keep your Super Admin access and at least one active Super Admin.']);
            }
            $before = $target->role;
            if ($before !== $values['role']) {
                $target->update(['role' => $values['role']]);
                AdminAuditLog::record('access_changed', $target->email, 'Changed '.$target->name.' from '.ucfirst($before).' to '.ucfirst($values['role']).'.', ['before' => $before, 'after' => $values['role']]);
            }
        });
        return back()->with('success', 'Account access saved.');
    }
    public function password()
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        return view('admin.manage.password');
    }
    public function updatePassword(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $values = $request->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|max:255|confirmed|different:current_password']);
        DB::transaction(function () use ($values, $request) {
            $request->user()->update(['password' => $values['password']]);
            $request->user()->forceFill(['remember_token' => Str::random(60)])->save();
            if (config('session.driver') === 'database') DB::table(config('session.table', 'sessions'))->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
            AdminAuditLog::record('password_changed', $request->user()->email, 'Changed their own password.');
        });
        $request->session()->regenerate();
        return back()->with('success', 'Your password has been changed.');
    }
}
