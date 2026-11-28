<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactAnswered extends Notification
{
    public function __construct(private string $status, private string $supervisorName, private ?string $supervisorEmail = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('ONENI: answer to your contact request');

        if ($this->status === 'accepted') {
            return $mail->line($this->supervisorName.' accepted your contact request.')
                ->line('You can now reach them at: '.$this->supervisorEmail);
        }

        return $mail->line($this->supervisorName.' declined your contact request.');
    }
}