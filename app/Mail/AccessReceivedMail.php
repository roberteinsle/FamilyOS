<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Thanks for a confirmed request and says what happens next (AccessRequestService::confirm). */
class AccessReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param ?string $decider who approves requests on this instance (RegistrationSettings) */
    public function __construct(public string $firstName, public ?string $decider) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Thank you for your request to :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.access-received');
    }
}
