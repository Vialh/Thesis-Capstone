<?php

namespace App\Services;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountSessions
{
    public const ALREADY_SIGNED_IN = 'This account is already signed in on another device or browser. Sign out there first, or wait for that session to expire after 3 minutes of inactivity.';

    // Must be called while holding the account row lock, including when claiming a login.
    public static function closeExpired(User $user): void
    {
        LoginLog::where('user_id', $user->id)->whereNull('signed_out_at')
            ->where('updated_at', '<=', now()->subSeconds(180))
            ->update(['signed_out_at' => now(), 'updated_at' => now()]);
    }

    public static function touchCurrent(Request $request): bool
    {
        $user = $request->user();
        $id = $request->session()->get('login_log_id');
        if (!$id) return true;

        return DB::transaction(function () use ($user, $id, $request) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $login = LoginLog::where('user_id', $user->id)->whereKey($id)->whereNull('signed_out_at')->first();
            if (!$login) return false;
            // Background polling cannot keep the account occupied after its idle timeout.
            $activity = (int) $request->session()->get('user_last_activity', now()->timestamp);
            $login->update(['updated_at' => \Illuminate\Support\Carbon::createFromTimestamp($activity)]);
            return true;
        });
    }

    public static function epoch(User $user): string
    {
        return DB::table('shop_settings')->where('key', 'account_session_epoch:'.$user->id)->value('value') ?? 'initial';
    }

    public static function revoke(User $user, ?Request $currentRequest = null): void
    {
        $keepCurrent = $currentRequest?->user()?->is($user) && $currentRequest->hasSession();
        $epoch = (string) Str::uuid();
        // Persistent per-account revocation also covers file and cache sessions.
        DB::table('shop_settings')->updateOrInsert(
            ['key' => 'account_session_epoch:'.$user->id],
            ['value' => $epoch, 'created_at' => now(), 'updated_at' => now()],
        );
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        LoginLog::where('user_id', $user->id)->whereNull('signed_out_at')
            ->when($keepCurrent && $currentRequest->session()->get('login_log_id'),
                fn ($query) => $query->where('id', '!=', $currentRequest->session()->get('login_log_id')))
            ->update(['signed_out_at' => now(), 'updated_at' => now()]);
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($keepCurrent, fn ($query) => $query->where('id', '!=', $currentRequest->session()->getId()))->delete();
        }
        if ($keepCurrent) $currentRequest->session()->put('account_session_epoch', $epoch);
    }
}
