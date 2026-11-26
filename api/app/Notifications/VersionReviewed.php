<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VersionReviewed extends Notification
{
    public function __construct(private string $status, private string $title, private ?string $reason = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('Your ONENI post update was reviewed');

        if ($this->status === 'approved') {
            return $mail->line('Your update to "'.$this->title.'" was approved and is now live.')
                ->action('Open ONENI', config('app.frontend_url'));
        }

        return $mail->line('Your update to "'.$this->title.'" was not approved.')
            ->line('Reason: '.$this->reason)
            ->line('You can submit a corrected version.')
            ->action('Open ONENI', config('app.frontend_url'));
    }
}