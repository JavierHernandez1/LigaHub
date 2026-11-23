<?php

namespace App\Jobs;

use App\Mail\ResultMail;
use Illuminate\Mail\Mailable;

class SendResultMail extends SendBusinessMail
{
    public const KIND = 'result';

    protected function message(array $data): Mailable
    {
        return new ResultMail($data);
    }
}
