<?php

namespace App\Mail;

use App\Services\Access\AccessRequestService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Asks whether the request really comes from the owner of the address (AccessRequestService::submit). */
class AccessConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $url, public string $firstName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Please confirm your email address for :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.access-confirmation',
            with: ['days' => AccessRequestService::CONFIRM_DAYS],
        );
    }
}
