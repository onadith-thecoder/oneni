<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactRequested extends Notification
{
    public function __construct(private string $expertName, private string $institution) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('ONENI: an industry expert wants to contact you')
            ->line($this->expertName.' from '.$this->institution.' sent you a contact request about a post you reposted.')
            ->line('Open ONENI to read the message and accept or decline. Their email stays hidden until you accept.')
            ->action('Open ONENI', config('app.frontend_url'));
    }
}