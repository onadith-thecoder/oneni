<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PostRecognised extends Notification
{
    public function __construct(private string $postTitle, private string $institution, private string $supervisorName) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('ONENI: your post received recognition')
            ->line('Your post "'.$this->postTitle.'" received recognition from an industry expert at '.$this->institution.'.')
            ->line('Please stay in touch with your supervisor, '.$this->supervisorName.', for more information about it.')
            ->line('Please do not share personal contact details with anyone until your supervisor confirms it is safe.')
            ->action('Open ONENI', config('app.frontend_url'));
    }
}