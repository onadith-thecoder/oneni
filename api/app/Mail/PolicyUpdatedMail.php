<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells an approved account that the Privacy Policy was updated. */
class PolicyUpdatedMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $personName,
        public string $reviewedOn,
        public string $summary,
        public string $policyUrl,
        public string $privacyEmail,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'ONENI Privacy Policy updated on '.$this->reviewedOn);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.policy-updated');
    }
}
