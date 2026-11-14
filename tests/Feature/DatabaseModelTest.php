<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Competition;
use App\Models\Fixture;
use App\Models\MatchEvent;
use App\Models\Player;
use App\Models\Season;
use App\Models\Team;
use App\Models\Venue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DatabaseModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_database_demonstrates_core_relationships(): void
    {
        $this->seed();

        $this->assertDatabaseCount('competitions', 1);
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('teams', 4);
        $this->assertDatabaseCount('players', 24);
        $this->assertDatabaseCount('fixtures', 4);
        $this->assertDatabaseCount('match_events', 4);

        $season = Season::with(['competition', 'category', 'teams', 'fixtures.events'])->firstOrFail();

        $this->assertSame('LigaHub Municipal', $season->competition->name);
        $this->assertSame('Senior Masculino', $season->category->name);
        $this->assertCount(4, $season->teams);
        $this->assertCount(4, $season->fixtures);
        $firstFixture = $season->fixtures->sortBy('scheduled_at')->first();
        $this->assertCount(4, $firstFixture->events);
        foreach ([$firstFixture->home_team_id => $firstFixture->home_score, $firstFixture->away_team_id => $firstFixture->away_score] as $teamId => $score) {
            $this->assertSame($score, $firstFixture->events->where('team_id', $teamId)->where('type', 'goal')->count());
        }

        $team = Team::with('players')->where('slug', 'atletico-centro')->firstOrFail();

        $this->assertCount(6, $team->players);
        $this->assertSame(1, $team->players->first()->pivot->squad_number);
        $this->assertSame($season->id, $team->players->first()->pivot->season_id);
    }

    public function test_player_team_pivot_keeps_extra_squad_data_from_code(): void
    {
        $season = Season::factory()->create([
            'name' => '2026/2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
            'status' => 'active',
        ]);
        $team = Team::factory()->create();
        $player = Player::factory()->create();

        $team->players()->attach($player->id, [
            'season_id' => $season->id,
            'squad_number' => 10,
            'position' => 'midfielder',
            'joined_on' => '2026-09-01',
            'left_on' => null,
            'is_captain' => true,
        ]);

        $other = $player->squadMemberships()->create([
            'season_id' => Season::factory()->create()->id,
            'team_id' => $team->id,
            'squad_number' => 10,
            'position' => 'midfielder',
            'joined_on' => '2025-09-01',
        ]);
        $player->squadMemberships()->where('season_id', $season->id)->firstOrFail()->update([
            'squad_number' => 8,
            'position' => 'forward',
        ]);

        $playerWithTeam = Player::with('teams')->firstOrFail();
        $pivot = $playerWithTeam->teams->firstWhere('pivot.season_id', $season->id)->pivot;

        $this->assertSame(8, $pivot->squad_number);
        $this->assertSame('forward', $pivot->position);
        $this->assertTrue((bool) $pivot->is_captain);
        $this->assertSame(10, $other->fresh()->squad_number);
        $this->assertSame('midfielder', $other->fresh()->position);
        $this->assertDatabaseHas('player_team', [
            'player_id' => $player->id,
            'team_id' => $team->id,
            'season_id' => $season->id,
            'squad_number' => 8,
            'position' => 'forward',
            'is_captain' => true,
        ]);
    }

    public function test_fixtures_link_season_teams_venue_and_events(): void
    {
        $competition = Competition::factory()->create();
        $category = Category::factory()->create();
        $season = Season::factory()->create([
            'competition_id' => $competition->id,
            'category_id' => $category->id,
        ]);
        $venue = Venue::factory()->create();
        $homeTeam = Team::factory()->create(['venue_id' => $venue->id]);
        $awayTeam = Team::factory()->create();
        $player = Player::factory()->create();

        $homeTeam->players()->attach($player->id, [
            'season_id' => $season->id,
            'squad_number' => 9,
            'position' => 'forward',
            'joined_on' => $season->starts_on,
            'is_captain' => false,
        ]);

        $fixture = Fixture::factory()->completed()->create([
            'season_id' => $season->id,
            'home_team_id' => $homeTeam->id,
            'away_team_id' => $awayTeam->id,
            'venue_id' => $venue->id,
            'matchday' => 3,
        ]);

        MatchEvent::factory()->create([
            'fixture_id' => $fixture->id,
            'team_id' => $homeTeam->id,
            'player_id' => $player->id,
            'type' => 'goal',
            'minute' => 64,
        ]);

        $fixture->load(['season.competition', 'homeTeam.players', 'awayTeam', 'venue', 'events.player']);

        $this->assertSame($competition->id, $fixture->season->competition->id);
        $this->assertSame($homeTeam->id, $fixture->homeTeam->id);
        $this->assertSame($awayTeam->id, $fixture->awayTeam->id);
        $this->assertSame($venue->id, $fixture->venue->id);
        $this->assertSame('goal', $fixture->events->first()->type);
        $this->assertSame($player->id, $fixture->events->first()->player->id);
    }

    public function test_soft_deleted_team_stays_available_for_historical_queries(): void
    {
        $this->seed();

        $team = Team::where('slug', 'atletico-centro')->firstOrFail();
        $fixtureId = $team->homeFixtures()->firstOrFail()->id;

        $team->delete();

        $this->assertSoftDeleted('teams', ['id' => $team->id]);
        $this->assertNotNull(Team::withTrashed()->find($team->id));
        $fixture = Fixture::findOrFail($fixtureId);
        $away = $fixture->awayTeam;
        $away->delete();
        $this->assertSame($team->id, $fixture->homeTeam->id);
        $this->assertSame($away->id, $fixture->fresh()->awayTeam->id);
        $historical = Fixture::with(['homeTeam', 'awayTeam'])->findOrFail($fixtureId);
        $this->assertTrue($historical->homeTeam->trashed());
        $this->assertTrue($historical->awayTeam->trashed());
    }

    public function test_database_rejects_a_fixture_with_the_same_home_and_away_team(): void
    {
        $fixture = Fixture::factory()->create();
        $this->assertFixtureCheck($fixture, ['away_team_id' => $fixture->home_team_id], 'fixtures_distinct_teams');
    }

    public function test_database_requires_both_scores_or_neither_score(): void
    {
        $fixture = Fixture::factory()->create();
        foreach ([[null, null], [2, 1], [0, 0]] as [$home, $away]) {
            $fixture->update(['home_score' => $home, 'away_score' => $away]);
            $this->assertDatabaseHas('fixtures', ['id' => $fixture->id, 'home_score' => $home, 'away_score' => $away]);
        }

        $this->assertFixtureCheck($fixture, ['home_score' => 1, 'away_score' => null], 'fixtures_complete_score');
        $this->assertFixtureCheck($fixture, ['home_score' => null, 'away_score' => 0], 'fixtures_complete_score');
    }

    public function test_database_allows_only_one_team_per_player_and_season(): void
    {
        $event = MatchEvent::factory()->create();
        $member = $event->player->squadMemberships()->firstOrFail();
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('player_team.player_id, player_team.season_id');
        $event->player->squadMemberships()->create([
            ...$member->only('season_id', 'squad_number', 'position', 'joined_on'),
            'team_id' => $event->fixture->away_team_id,
        ]);
    }

    public function test_acta_and_official_score_are_independent_and_hard_delete_still_cascades(): void
    {
        $event = MatchEvent::factory()->create(['type' => 'goal']);
        $fixture = $event->fixture;
        $fixture->update(['home_score' => 0, 'away_score' => 0]);
        $event->delete();
        $this->assertSame(0, $fixture->fresh()->home_score);

        $event = MatchEvent::factory()->for($fixture)->create();
        $fixture->forceDelete();
        $this->assertModelMissing($event);
    }

    public function test_event_factory_creates_and_reuses_eligible_players_for_both_teams(): void
    {
        $home = MatchEvent::factory()->create();
        $fixture = $home->fixture;
        $away = MatchEvent::factory()->for($fixture)->create(['team_id' => $fixture->away_team_id]);
        $this->assertSame($fixture->home_team_id, $home->team_id);
        $this->assertSame($fixture->away_team_id, $away->team_id);
        $this->assertTrue($fixture->scheduled_at->betweenIncluded($fixture->season->starts_on, $fixture->season->ends_on->endOfDay()));
        $this->assertSame($away->player_id, MatchEvent::factory()->for($fixture)->create(['team_id' => $away->team_id])->player_id);
        $away->player->squadMemberships()->firstOrFail()->update(['left_on' => $fixture->scheduled_at->toDateString()]);
        $this->assertTrue($away->update(['minute' => 7]));
    }

    public function test_invalid_event_team_and_affiliation_are_rejected_on_create_and_update(): void
    {
        $event = MatchEvent::factory()->create();
        $fixture = $event->fixture;
        $member = $event->player->squadMemberships()->firstOrFail();
        $this->assertInvalidEvent($event, ['team_id' => Team::factory()->create()->id], 'team_id');
        $this->assertInvalidEvent($event, ['team_id' => $fixture->away_team_id], 'player_id');
        $member->update(['season_id' => Season::factory()->create()->id]);
        $this->assertInvalidEvent($event, [], 'player_id');
        $member->update(['season_id' => $fixture->season_id, 'joined_on' => $fixture->scheduled_at->copy()->addDay()]);
        $this->assertInvalidEvent($event, [], 'player_id');
        $member->update(['joined_on' => $fixture->scheduled_at->copy()->subDays(2), 'left_on' => $fixture->scheduled_at->copy()->subDay()]);
        $this->assertInvalidEvent($event, [], 'player_id');
        $this->assertDatabaseCount('match_events', 1);
    }

    public function test_unidentified_players_require_an_explanatory_note_for_goals_and_cards(): void
    {
        $event = MatchEvent::factory()->create();
        $this->assertInvalidEvent($event, ['type' => 'goal', 'player_id' => null, 'notes' => ''], 'player_id');
        $this->assertInvalidEvent($event, ['type' => 'substitution', 'player_id' => null, 'notes' => 'Jugador sin ficha'], 'player_id');
        $this->assertInvalidEvent($event, ['type' => 'unknown'], 'type');
        $this->assertTrue($event->update(['type' => 'goal', 'player_id' => null, 'notes' => 'Jugador local sin ficha registrada']));
    }

    private function assertFixtureCheck(Fixture $fixture, array $overrides, string $constraint): void
    {
        $attributes = array_replace($fixture->getAttributes(), $overrides);
        unset($attributes['id']);
        $attributes['matchday'] = 100;

        foreach ([
            fn () => DB::table('fixtures')->insert($attributes),
            fn () => DB::table('fixtures')->where('id', $fixture->id)->update($overrides),
        ] as $write) {
            try {
                $write();
                $this->fail("Expected CHECK {$constraint} to reject the write.");
            } catch (QueryException $exception) {
                $this->assertStringContainsString("CHECK constraint failed: {$constraint}", $exception->getMessage());
            }
        }
    }

    private function assertInvalidEvent(MatchEvent $event, array $overrides, string $field): void
    {
        foreach ([
            fn () => MatchEvent::create(array_replace($event->getAttributes(), $overrides)),
            fn () => $event->fresh()->update($overrides),
        ] as $write) {
            try {
                $write();
                $this->fail("Expected event validation for {$field}.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
        }
    }
}
