<?php

namespace App\Listeners;

use App\Events\FixtureChanged;
use App\Services\MailOutbox;

class QueueFixtureChangedMail
{
    public function handle(FixtureChanged $event): void
    {
        app(MailOutbox::class)->record('changed', $event);
    }
}
