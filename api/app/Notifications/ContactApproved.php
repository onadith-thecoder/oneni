<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactApproved extends Notification
{
    public function __construct(private string $postTitle, private string $supervisorName) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('ONENI: your supervisor approved the contact request')
            ->line($this->supervisorName.' approved the industry expert\'s contact request about your post "'.$this->postTitle.'".')
            ->line('Your supervisor will talk to you and arrange any introduction safely. Please wait for their guidance.');
    }
}