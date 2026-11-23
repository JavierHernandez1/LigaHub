<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class FixtureScheduledMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nuevo partido en tu calendario | LigaHub');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.fixture-scheduled');
    }
}
