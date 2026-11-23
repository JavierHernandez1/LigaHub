<?php

namespace App\Jobs;

use App\Mail\FixtureChangedMail;
use Illuminate\Mail\Mailable;

class SendFixtureChangedMail extends SendBusinessMail
{
    public const KIND = 'changed';

    protected function message(array $data): Mailable
    {
        return new FixtureChangedMail($data);
    }
}
