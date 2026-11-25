<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountReviewed extends Notification
{
    public function __construct(private string $status, private ?string $reason = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('Your ONENI account review');

        if ($this->status === 'approved') {
            return $mail->line('Your ONENI account has been approved. You can now use the platform.')
                ->action('Open ONENI', config('app.frontend_url'));
        }

        return $mail->line('Your account could not be approved yet.')
            ->line('Reason: '.$this->reason)
            ->line('Please log in, upload corrected documents and we will review your account again.')
            ->action('Open ONENI', config('app.frontend_url'));
    }
}