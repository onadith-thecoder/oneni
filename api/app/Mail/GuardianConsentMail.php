<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class GuardianConsentMail extends Mailable
{
    public function __construct(
        public string $guardianName,
        public string $childName,
        public string $url,
        public int $days,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your consent is needed for a ONENI account');
    }

    public function content(): Content
    {
        $g = e($this->guardianName);
        $c = e($this->childName);
        $u = e($this->url);

        $html = "<p>Dear {$g},</p>"
            ."<p><strong>{$c}</strong> has asked to join ONENI, a supervisor-guided research platform for students. "
            .'Because they are under 16, the law asks for a parent or legal guardian to give consent.</p>'
            ."<p>Please read the Privacy Policy and give or refuse consent here:<br><a href=\"{$u}\">{$u}</a></p>"
            ."<p>This link works for {$this->days} days. If you do not know about this request, ignore this email and nothing will happen.</p>"
            .'<p>ONENI</p>';

        return new Content(htmlString: $html);
    }
}