<?php

namespace App\Jobs;

use App\Mail\FixtureScheduledMail;
use Illuminate\Mail\Mailable;

class SendFixtureScheduledMail extends SendBusinessMail
{
    public const KIND = 'scheduled';

    protected function message(array $data): Mailable
    {
        return new FixtureScheduledMail($data);
    }
}
