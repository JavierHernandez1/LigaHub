<?php

namespace App\Jobs;

use App\Mail\SquadMail;
use Illuminate\Mail\Mailable;

class SendSquadMail extends SendBusinessMail
{
    public const KIND = 'squad';

    protected function message(array $data): Mailable
    {
        return new SquadMail($data);
    }
}
