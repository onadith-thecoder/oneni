<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the author that a message of theirs was removed after a report, with the reason and how to ask for a review. */
class MessageRemovedMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $authorName,
        public string $messageText,
        public string $categoryLabel,
        public ?string $note,
        public string $privacyEmail,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'A message of yours on ONENI was removed');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.message-removed');
    }
}
