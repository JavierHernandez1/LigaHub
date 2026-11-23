<?php

namespace App\Listeners;

use App\Events\SquadMembershipChanged;
use App\Services\MailOutbox;

class QueueSquadMail
{
    public function handle(SquadMembershipChanged $event): void
    {
        app(MailOutbox::class)->record('squad', $event);
    }
}
