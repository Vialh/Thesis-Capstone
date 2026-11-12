<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'role',
    'status',
    'archived_at',
    'must_change_password',
])]
#[Hidden(['password', 'remember_token', 'settings_pin'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if ($user->role === 'super_admin' && static::where('role', 'super_admin')->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Only one Super Admin is allowed.']);
            }
        });
        static::updating(function (User $user) {
            if ($user->getRawOriginal('role') !== 'super_admin' && $user->role === 'super_admin') {
                throw \Illuminate\Validation\ValidationException::withMessages(['role' => 'Accounts cannot be promoted to Super Admin.']);
            }
            if ($user->getRawOriginal('role') === 'super_admin' && (
                $user->isDirty('id') || $user->role !== 'super_admin' || $user->status !== 'active' || $user->archived_at !== null
            )) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'role' => 'The Super Admin cannot be demoted, deactivated, or archived.',
                ]);
            }
        });
        static::deleting(function (User $user) {
            if ($user->getRawOriginal('role') === 'super_admin') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'account' => 'The Super Admin cannot be deleted.',
                ]);
            }
        });
        static::updated(function (User $user) {
            if ($user->wasChanged('password')) {
                $user->notify(new \App\Notifications\PasswordChanged());
            }
        });
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'archived_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }
}
