<?php

use Illuminate\Support\Facades\DB;

function sprintFourDatabaseSnapshot(): array
{
    return collect(['users', 'competitions', 'seasons', 'teams', 'players', 'fixtures', 'player_team', 'match_events', 'jobs', 'mail_deliveries'])
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->orderBy('id')->get()->toJson()])->all();
}
