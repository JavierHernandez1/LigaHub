<?php

namespace Database\Seeders;

use App\Models\Fixture;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo assignments are only intended for local and testing environments.');
        }

        $team = Team::where('slug', 'atletico-centro')->first();
        if (! $team) {
            return;
        }

        $coach = User::withRole('coach')->where('email', 'coach@ligahub.test')->first();
        if ($coach) {
            $team->coaches()->syncWithoutDetaching([$coach->id]);
        }

        $referee = User::withRole('referee')->where('email', 'referee@ligahub.test')->first();
        $fixture = Fixture::involvingTeam($team->id)->whereNull('referee_id')
            ->whereHas('season.competition', fn ($query) => $query->where('slug', 'ligahub-municipal'))
            ->orderBy('id')->first();
        if ($referee && $fixture && ! Fixture::assignedTo($referee)->exists()) {
            $fixture->referee()->associate($referee)->save();
        }

        $account = User::withRole('player')->where('email', 'player@ligahub.test')->first();
        if ($account && ! $account->player()->exists()) {
            $player = $team->players()->whereNull('players.user_id')->orderBy('players.id')->first();
            if ($player) {
                $player->account()->associate($account)->save();
            }
        }
    }
}
