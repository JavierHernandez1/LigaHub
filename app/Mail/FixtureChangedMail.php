<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class FixtureChangedMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Cambios en un partido | LigaHub');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.fixture-changed');
    }
}
