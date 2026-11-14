<?php

namespace Database\Factories;

use App\Models\Fixture;
use App\Models\MatchEvent;
use App\Models\Player;
use App\Models\PlayerTeam;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchEvent>
 */
class MatchEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'fixture_id' => Fixture::factory(),
            'team_id' => fn (array $attributes) => Fixture::findOrFail($attributes['fixture_id'])->home_team_id,
            'player_id' => function (array $attributes): int {
                $fixture = Fixture::findOrFail($attributes['fixture_id']);
                $teamId = (int) $attributes['team_id'];
                if (! in_array($teamId, [(int) $fixture->home_team_id, (int) $fixture->away_team_id], true)) {
                    throw new \InvalidArgumentException('The team must participate in the fixture.');
                }

                $member = PlayerTeam::forFixture($fixture, $teamId)->whereHas('player', fn ($query) => $query->withoutTrashed())->first();
                if ($member) {
                    return $member->player_id;
                }

                $occupied = PlayerTeam::where('season_id', $fixture->season_id)->where('team_id', $teamId)->pluck('squad_number');
                $available = array_diff(range(1, 255), $occupied->all());
                if ($available === []) {
                    throw new \LogicException('No squad number is available for the fixture factory.');
                }

                $player = Player::factory()->create();
                $player->squadMemberships()->create([
                    'team_id' => $teamId,
                    'season_id' => $fixture->season_id,
                    'squad_number' => reset($available),
                    'position' => 'forward',
                    'joined_on' => $fixture->scheduled_at->toDateString(),
                ]);

                return $player->id;
            },
            'type' => fake()->randomElement(MatchEvent::TYPES),
            'minute' => fake()->numberBetween(1, 90),
            'extra_minute' => fake()->optional(0.2)->numberBetween(1, 8),
            'notes' => fake()->optional(0.25)->sentence(6),
        ];
    }
}
