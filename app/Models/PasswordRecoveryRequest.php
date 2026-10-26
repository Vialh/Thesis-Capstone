<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PasswordRecoveryRequest extends Model {
    protected $guarded = ['id'];
    protected function casts(): array { return ['reviewed_at'=>'datetime','expires_at'=>'datetime','used_at'=>'datetime']; }
    public function user() { return $this->belongsTo(User::class); }
}
