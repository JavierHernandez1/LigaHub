<?php

namespace App\Listeners;

use App\Events\UserJoined;
use App\Services\MailOutbox;

class QueueWelcomeMail
{
    public function handle(UserJoined $event): void
    {
        app(MailOutbox::class)->record('welcome', $event);
    }
}
