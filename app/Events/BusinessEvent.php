<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Str;

abstract class BusinessEvent
{
    use Dispatchable;

    public string $eventId;

    public function __construct(public int $id)
    {
        $this->eventId = (string) Str::uuid();
    }
}
