<?php

namespace App\Providers;

use App\Events;
use App\Listeners;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach ([
            Events\UserJoined::class => Listeners\QueueWelcomeMail::class,
            Events\FixtureScheduled::class => Listeners\QueueFixtureScheduledMail::class,
            Events\FixtureChanged::class => Listeners\QueueFixtureChangedMail::class,
            Events\ResultRecorded::class => Listeners\QueueResultMail::class,
            Events\SquadMembershipChanged::class => Listeners\QueueSquadMail::class,
        ] as $event => $listener) {
            Event::listen($event, $listener);
        }
    }
}
