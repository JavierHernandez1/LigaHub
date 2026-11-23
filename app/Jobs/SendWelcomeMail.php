<?php

namespace App\Jobs;

use App\Mail\WelcomeMail;
use Illuminate\Mail\Mailable;

class SendWelcomeMail extends SendBusinessMail
{
    public const KIND = 'welcome';

    protected function message(array $data): Mailable
    {
        return new WelcomeMail($data);
    }
}
