<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintFourQueriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_competition_seasons_link_to_an_isolated_calendar(): void
    {
        $competition = Competition::factory()->create();
        $season = Season::factory()->for($competition)->create(['name' => 'Temporada principal']);
        $deletedSeason = Season::factory()->for($competition)->create(['name' => 'Temporada retirada']);
        $otherSeason = Season::factory()->create(['name' => 'Temporada ajena']);
        $deletedSeason->delete();
        $fixture = Fixture::factory()->for($season)->completed()->create();
        $scheduled = Fixture::factory()->for($season)->create();
        $other = Fixture::factory()->for($otherSeason)->completed()->create();
        $calendar = route('fixtures.index', ['season' => $season->id]);

        $this->get($calendar)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get(route('competitions.show', $competition))
            ->assertOk()->assertSeeText($season->name)->assertSee($calendar)
            ->assertDontSeeText($deletedSeason->name)->assertDontSeeText($otherSeason->name);

        $this->get($calendar.'&status=completed')
            ->assertOk()->assertSee(route('fixtures.show', $fixture))
            ->assertDontSee(route('fixtures.show', $scheduled))->assertDontSee(route('fixtures.show', $other));

        $this->getJson(route('fixtures.index', ['season' => $deletedSeason->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('season');
    }

    public function test_fixture_filters_compose_for_home_and_away_without_leaking_other_rows(): void
    {
        $team = Team::factory()->create();
        $day = '2026-11-16';
        $home = Fixture::factory()->completed()->create(['home_team_id' => $team->id, 'scheduled_at' => $day.' 00:00:00']);
        $away = Fixture::factory()->completed()->create(['away_team_id' => $team->id, 'scheduled_at' => $day.' 23:59:59']);
        $unrelated = Fixture::factory()->completed()->create(['scheduled_at' => $day.' 12:00:00']);
        $otherStatus = Fixture::factory()->create(['away_team_id' => $team->id, 'scheduled_at' => $day.' 12:00:00']);
        $otherDay = Fixture::factory()->completed()->create(['away_team_id' => $team->id, 'scheduled_at' => '2026-11-17 00:00:00']);
        $retired = Fixture::factory()->completed()->create(['home_team_id' => $team->id, 'scheduled_at' => $day.' 12:00:00']);
        $retired->delete();

        $this->actingAs(User::factory()->create())->get(route('fixtures.index', [
            'team' => $team->id, 'status' => 'completed', 'from' => $day, 'until' => $day,
        ]))->assertOk()
            ->assertSee(route('fixtures.show', $home))->assertSee(route('fixtures.show', $away))
            ->assertDontSee(route('fixtures.show', $unrelated))->assertDontSee(route('fixtures.show', $otherStatus))
            ->assertDontSee(route('fixtures.show', $otherDay))->assertDontSee(route('fixtures.show', $retired));

        $this->getJson(route('fixtures.index', ['team' => ['bad'], 'from' => $day, 'until' => '2026-11-15']))
            ->assertUnprocessable()->assertJsonValidationErrors(['team', 'until']);
    }

    public function test_active_competitions_require_the_requested_type_and_a_current_active_season(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 16));
        $active = Competition::factory()->create(['name' => 'Liga vigente', 'type' => 'league']);
        $draft = Competition::factory()->create(['name' => 'Liga borrador', 'type' => 'league']);
        $past = Competition::factory()->create(['name' => 'Liga anterior', 'type' => 'league']);
        $cup = Competition::factory()->create(['name' => 'Copa vigente', 'type' => 'cup']);

        $day = today()->toDateString();
        $season = ['starts_on' => $day, 'ends_on' => $day, 'status' => 'active'];
        Season::factory()->for($active)->create($season);
        Season::factory()->for($draft)->create([...$season, 'status' => 'draft']);
        Season::factory()->for($past)->create([...$season, 'starts_on' => '2025-01-01', 'ends_on' => '2025-12-31']);
        Season::factory()->for($cup)->create($season);

        $this->actingAs(User::factory()->create())->get(route('competitions.index', ['active' => '1', 'type' => 'league']))
            ->assertOk()->assertSeeText('Liga vigente')
            ->assertDontSeeText('Liga anterior')->assertDontSeeText('Liga borrador')->assertDontSeeText('Copa vigente');
    }
}
