<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A family notification sent through the family's own SMTP account. Holds
 * no sign-in links or tokens: the button only opens a page of the app.
 */
class FamilyNotificationMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $subjectLine,
        public string $body,
        public string $url,
        public string $fromAddress,
        public ?string $fromName,
        public string $mailLocale,
    ) {
        $this->locale($mailLocale);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->fromAddress, $this->fromName ?: (string) config('app.name')),
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.family-notification');
    }
}
