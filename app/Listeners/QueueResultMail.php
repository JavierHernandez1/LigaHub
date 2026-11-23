<?php

namespace App\Listeners;

use App\Events\ResultRecorded;
use App\Services\MailOutbox;

class QueueResultMail
{
    public function handle(ResultRecorded $event): void
    {
        app(MailOutbox::class)->record('result', $event);
    }
}
