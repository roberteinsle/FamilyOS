<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The answer to a request for an invitation (AccessRequestService::invite). */
class AccessInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $url, public string $firstName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your invitation to :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.access-invitation',
            with: ['days' => (int) config('familyos.invitation_ttl_days')],
        );
    }
}
