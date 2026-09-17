<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProfileUpdatedNotification extends Notification
{
    use Queueable;

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'title' => 'Profile Updated',
            'message' => 'Your profile has been updated by Smart Spend Admin',
            'updated_by' => 'Smart Spend Admin',
            'link' => url('/profile'),
            'icon' => 'user-cog',
            'color' => 'primary',
        ];
    }
}
