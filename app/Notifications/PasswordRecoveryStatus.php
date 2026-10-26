<?php
namespace App\Notifications;
use Illuminate\Notifications\Notification;
class PasswordRecoveryStatus extends Notification {
    public function __construct(private string $message, private bool $admin = false) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toArray(object $notifiable): array {
        return ['message'=>$this->message, 'url'=>$this->admin ? route('admin.password-recovery.index') : null];
    }
}
