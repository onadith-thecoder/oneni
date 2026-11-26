<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaperSubmitted extends Notification
{
    public function __construct(
        private string $postTitle,
        private string $studentName,
        private string $studentEmail,
        private string $method,
        private ?string $driveLink,
        private ?string $path,
        private ?string $name,
        private ?string $mime,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('ONENI: full paper from '.$this->studentName)
            ->replyTo($this->studentEmail, $this->studentName)
            ->line($this->studentName.' sent the full paper for the post "'.$this->postTitle.'".');

        if ($this->method === 'drive_link') {
            return $mail->line('The paper is on Google Drive:')->action('Open the paper', $this->driveLink);
        }

        return $mail->line('The paper is attached to this email.')
            ->attach($this->path, ['as' => $this->name, 'mime' => $this->mime]);
    }
}