<?php

namespace App\Listeners;

use App\Events\FixtureScheduled;
use App\Services\MailOutbox;

class QueueFixtureScheduledMail
{
    public function handle(FixtureScheduled $event): void
    {
        app(MailOutbox::class)->record('scheduled', $event);
    }
}
