<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAuditLog extends Model
{
    protected $guarded = [];
    protected $casts = ['changes' => 'array'];

    public static function record(string $action, string $subject, string $summary, array $changes = []): self
    {
        $user = auth()->user();
        return static::create(['user_id' => $user?->id, 'actor_name' => $user?->name ?? 'System',
            'actor_email' => $user?->email, 'action' => $action, 'subject' => $subject,
            'summary' => $summary, 'changes' => $changes ?: null]);
    }
}
