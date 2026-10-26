<?php
namespace App\Notifications;

use Illuminate\Notifications\Notification;

class PasswordChanged extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => 'Your password was changed successfully. If this was not you, contact the shop owner immediately.'];
    }
}
