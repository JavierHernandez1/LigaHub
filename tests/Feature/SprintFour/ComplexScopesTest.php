<?php

use App\Models\Competition;
use App\Models\Fixture;
use App\Models\MatchEvent;
use App\Models\Player;
use App\Models\PlayerTeam;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use App\Services\SeasonReports;
use Illuminate\Support\Facades\DB;

function sprintFourAffiliation(Player $player, Team $team, Season $season, array $attributes = []): PlayerTeam
{
    return PlayerTeam::create(['player_id' => $player->id, 'team_id' => $team->id, 'season_id' => $season->id,
        'squad_number' => 1, 'position' => 'defender', 'joined_on' => $season->starts_on->toDateString(), ...$attributes]);
}

it('aggregates home away and roster activity without duplicating or mixing seasons', function () {
    $a = Season::factory()->create();
    $b = Season::factory()->create();
    $team = Team::factory()->create();
    $onlyOther = Team::factory()->create();
    $player = Player::factory()->create();
    sprintFourAffiliation($player, $team, $a);
    sprintFourAffiliation($player, $onlyOther, $b);
    Fixture::factory()->for($a)->completed()->create(['home_team_id' => $team->id]);
    Fixture::factory()->for($a)->completed()->create(['away_team_id' => $team->id]);
    Fixture::factory()->for($a)->create(['home_team_id' => $team->id]);
    Fixture::factory()->for($a)->create(['away_team_id' => $team->id, 'status' => 'postponed']);
    Fixture::factory()->for($a)->create(['home_team_id' => $team->id, 'status' => 'cancelled']);
    $retiredFixture = Fixture::factory()->for($a)->completed()->create(['home_team_id' => $team->id]);
    $retiredFixture->delete();
    Fixture::factory()->for($b)->completed()->create(['home_team_id' => $team->id, 'away_team_id' => $onlyOther->id]);
    DB::enableQueryLog();
    $rows = Team::withSeasonActivity($a->id)->orderBy('id')->get();
    expect(DB::getQueryLog())->toHaveCount(1);
    DB::disableQueryLog();
    $row = $rows->firstWhere('id', $team->id);
    expect([$row->affiliated_players, $row->home_completed, $row->away_completed, $row->home_pending, $row->away_pending])
        ->toBe([1, 1, 1, 1, 1]);
    expect($rows->pluck('id'))->not->toContain($onlyOther->id)
        ->and($rows->pluck('id')->unique()->count())->toBe($rows->count());
    $other = Team::withSeasonActivity($b->id)->findOrFail($onlyOther->id);
    expect($other->affiliated_players)->toBe(1)->and($other->away_completed)->toBe(1);
    $team->delete();
    expect(Team::withTrashed()->withSeasonActivity($a->id)->findOrFail($team->id)->home_completed)->toBe(1);
});

it('composes the activity aggregate with coach assignment restrictions', function () {
    $season = Season::factory()->create();
    $coach = User::factory()->create(['role' => 'coach']);
    $assigned = Team::factory()->create();
    $assigned->coaches()->attach($coach);
    Fixture::factory()->for($season)->create(['home_team_id' => $assigned->id]);
    Fixture::factory()->for($season)->create();
    expect(Team::managedBy($coach)->withSeasonActivity($season->id)->pluck('id')->all())->toBe([$assigned->id]);
});

it('counts only recorded cards of the selected season and finalized active fixtures', function () {
    $a = Season::factory()->create(['starts_on' => '2025-01-01', 'ends_on' => '2025-12-31']);
    $b = Season::factory()->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
    $oldTeam = Team::factory()->create();
    $newTeam = Team::factory()->create();
    $player = Player::factory()->create();
    $clean = Player::factory()->create();
    sprintFourAffiliation($player, $oldTeam, $a);
    sprintFourAffiliation($clean, $oldTeam, $a, ['squad_number' => 2]);
    sprintFourAffiliation($player, $newTeam, $b);
    $old = Fixture::factory()->for($a)->completed()->create(['home_team_id' => $oldTeam->id]);
    $current = Fixture::factory()->for($b)->completed()->create(['home_team_id' => $newTeam->id]);
    foreach (['yellow_card', 'yellow_card', 'red_card', 'goal'] as $index => $type) {
        MatchEvent::create(['fixture_id' => $old->id, 'team_id' => $oldTeam->id, 'player_id' => $player->id,
            'type' => $type, 'minute' => 10 + $index]);
    }
    MatchEvent::create(['fixture_id' => $current->id, 'team_id' => $newTeam->id, 'player_id' => $player->id, 'type' => 'red_card', 'minute' => 30]);
    $ignored = Fixture::factory()->for($a)->create(['home_team_id' => $oldTeam->id]);
    MatchEvent::create(['fixture_id' => $ignored->id, 'team_id' => $oldTeam->id, 'player_id' => $player->id, 'type' => 'red_card', 'minute' => 30]);
    $deleted = Fixture::factory()->for($a)->completed()->create(['home_team_id' => $oldTeam->id]);
    MatchEvent::create(['fixture_id' => $deleted->id, 'team_id' => $oldTeam->id, 'player_id' => $player->id, 'type' => 'red_card', 'minute' => 30]);
    $deleted->delete();
    $rows = Player::withSeasonDiscipline($a->id)->orderByDesc('red_cards')->get();
    expect($rows->pluck('id')->all())->toBe([$player->id, $clean->id])
        ->and([$rows[0]->yellow_cards, $rows[0]->red_cards, $rows[1]->yellow_cards, $rows[1]->red_cards])->toBe([2, 1, 0, 0]);
    $second = Player::withSeasonDiscipline($b->id)->findOrFail($player->id);
    expect([$second->yellow_cards, $second->red_cards])->toBe([0, 1]);
    $player->delete();
    expect(Player::withTrashed()->withSeasonDiscipline($a->id)->findOrFail($player->id)->red_cards)->toBe(1);
});

it('checks fixture participants season and inclusive affiliation dates for eligibility', function () {
    $a = Season::factory()->create(['starts_on' => '2025-01-01', 'ends_on' => '2025-12-31']);
    $b = Season::factory()->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
    $fixture = Fixture::factory()->for($a)->create(['scheduled_at' => '2025-06-15 18:00:00']);
    $team = $fixture->homeTeam;
    $eligible = Player::factory()->create();
    sprintFourAffiliation($eligible, $team, $a, ['joined_on' => '2025-06-15', 'left_on' => '2025-06-15']);
    sprintFourAffiliation($eligible, $fixture->awayTeam, $b);
    sprintFourAffiliation(Player::factory()->create(), $team, $a, ['squad_number' => 2, 'left_on' => '2025-06-14']);
    sprintFourAffiliation(Player::factory()->create(), $team, $a, ['squad_number' => 3, 'joined_on' => '2025-06-16']);
    $outsider = Team::factory()->create();
    sprintFourAffiliation(Player::factory()->create(), $outsider, $a);
    expect(PlayerTeam::forFixture($fixture, $team->id)->pluck('player_id')->all())->toBe([$eligible->id])
        ->and(PlayerTeam::forFixture($fixture, $outsider->id)->count())->toBe(0)
        ->and(PlayerTeam::forFixture($fixture, $fixture->away_team_id)->count())->toBe(0);
    $eligible->delete();
    $team->delete();
    expect(PlayerTeam::forFixture($fixture, $team->id)->with('player')->firstOrFail()->player->id)->toBe($eligible->id);
});

it('queries active competitions through season status dates and type without duplicate parents', function () {
    $league = Competition::factory()->create(['type' => 'league']);
    $cup = Competition::factory()->create(['type' => 'cup']);
    $inactive = Competition::factory()->create(['type' => 'league']);
    $settings = ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'active'];
    Season::factory()->for($league)->create($settings);
    Season::factory()->for($league)->create($settings);
    Season::factory()->for($cup)->create($settings);
    Season::factory()->for($inactive)->create([...$settings, 'status' => 'draft']);
    Season::factory()->for($inactive)->create([...$settings, 'starts_on' => '2025-01-01', 'ends_on' => '2025-12-31']);
    $removed = Season::factory()->for($inactive)->create($settings);
    $removed->delete();
    expect(Competition::ofType('league')->activeOn('2026-01-01')->pluck('id')->all())->toBe([$league->id])
        ->and(Competition::ofType('league')->activeOn('2026-12-31')->pluck('id')->all())->toBe([$league->id])
        ->and(Competition::activeOn('2027-01-01')->count())->toBe(0);
});

it('returns empty aggregates and zero totals for a season without participation', function () {
    $season = Season::factory()->create();
    expect(Team::withSeasonActivity($season->id)->count())->toBe(0)
        ->and(Player::withSeasonDiscipline($season->id)->count())->toBe(0)
        ->and(app(SeasonReports::class)->activity($season)['Equipos participantes'])->toBe(0)
        ->and(app(SeasonReports::class)->discipline($season)['totals']['Amarillas con jugador'])->toBe(0);
});
