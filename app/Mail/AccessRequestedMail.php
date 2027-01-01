<?php

namespace App\Mail;

use App\Support\AdminArea;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells an admin about a request. Only the name: the other details stay in the admin area. */
class AccessRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $name) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __(':name would like an invitation to :app', ['name' => $this->name, 'app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.access-requested',
            with: ['url' => rtrim((string) config('app.url'), '/').'/'.AdminArea::path().'/access-requests'],
        );
    }
}
