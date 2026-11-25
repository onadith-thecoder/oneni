<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChanged extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your ONENI password was changed')
            ->line('The password for your ONENI account was just changed.')
            ->line('If this was not you, reset your password immediately and contact the administrator.');
    }
}