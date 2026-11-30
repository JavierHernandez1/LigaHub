<?php

use App\Models\Fixture;
use App\Models\MatchEvent;
use App\Models\Player;
use App\Models\Season;

function sprintFourEndedSeason(array $attributes = []): Season
{
    return Season::factory()->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-03-31', 'status' => 'active', ...$attributes]);
}

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 4, 1)->startOfDay());
});

it('reviews the exact matchday repeatedly without persisting an invented closure', function () {
    $season = sprintFourEndedSeason();
    Fixture::factory()->for($season)->completed()->create(['matchday' => 1]);
    Fixture::factory()->for($season)->create(['matchday' => 1, 'status' => 'cancelled']);
    Fixture::factory()->for($season)->create(['matchday' => 2]);
    Fixture::factory()->create(['matchday' => 1]);
    $before = sprintFourDatabaseSnapshot();
    for ($i = 0; $i < 2; $i++) {
        $this->artisan('ligahub:review-matchday', ['season' => $season->id, 'matchday' => 1])
            ->expectsTable(['Revisión', 'Total'], [['Partidos', 2], ['Finalizados con marcador', 1], ['Cancelados', 1]])
            ->expectsOutput('Jornada apta para cierre. Revisión sin cambios.')->assertSuccessful();
    }
    expect(sprintFourDatabaseSnapshot())->toBe($before);
});

it('refuses incomplete matchdays without touching their data', function (string $status) {
    $season = sprintFourEndedSeason();
    Fixture::factory()->for($season)->create(['matchday' => 1, 'status' => $status]);
    $before = sprintFourDatabaseSnapshot();
    $this->artisan('ligahub:review-matchday', ['season' => $season->id, 'matchday' => 1])
        ->expectsOutput('La jornada tiene partidos pendientes o marcadores incompletos.')->assertFailed();
    expect(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['scheduled', 'postponed', 'completed']);

it('validates matchday syntax and existence in its own season', function (mixed $day, string $message) {
    $season = sprintFourEndedSeason();
    Fixture::factory()->create(['matchday' => 1]);
    $this->artisan('ligahub:review-matchday', ['season' => $season->id, 'matchday' => $day])
        ->expectsOutput($message)->assertFailed();
})->with([
    ['abc', 'Indica una jornada entera entre 1 y 65535.'],
    [0, 'Indica una jornada entera entre 1 y 65535.'],
    [1, 'La jornada no tiene partidos en esta temporada.'],
]);

it('summarizes activity with exact isolated metrics and no writes on repetition', function () {
    $this->seed();
    $season = Season::firstOrFail();
    $other = Fixture::factory()->create();
    $before = sprintFourDatabaseSnapshot();
    for ($i = 0; $i < 2; $i++) {
        $this->artisan('ligahub:activity-summary', ['season' => $season->id])
            ->expectsOutput('Actividad de 2026/2027')
            ->expectsTable(['Métrica', 'Total'], [
                ['Equipos participantes', 4], ['Jugadores afiliados', 24], ['Partidos', 4],
                ['Finalizados', 2], ['Pendientes', 2], ['Cancelados', 0], ['Árbitros distintos asignados', 1],
            ])->assertSuccessful();
    }
    $this->artisan('ligahub:activity-summary', ['season' => $other->season_id])
        ->expectsTable(['Métrica', 'Total'], [
            ['Equipos participantes', 2], ['Jugadores afiliados', 0], ['Partidos', 1],
            ['Finalizados', 0], ['Pendientes', 1], ['Cancelados', 0], ['Árbitros distintos asignados', 0],
        ])->assertSuccessful();
    expect(sprintFourDatabaseSnapshot())->toBe($before);
});

it('reports real cards and anonymous incidents without inventing sanctions', function () {
    $this->seed();
    $fixture = Fixture::whereNotNull('referee_id')->firstOrFail();
    MatchEvent::create(['fixture_id' => $fixture->id, 'team_id' => $fixture->home_team_id,
        'type' => 'red_card', 'minute' => 80, 'notes' => 'Jugador por identificar']);
    $other = Fixture::factory()->completed()->create();
    MatchEvent::create(['fixture_id' => $other->id, 'team_id' => $other->home_team_id,
        'type' => 'red_card', 'minute' => 80, 'notes' => 'Otra temporada']);
    $before = sprintFourDatabaseSnapshot();
    for ($i = 0; $i < 2; $i++) {
        $this->artisan('ligahub:discipline-summary', ['season' => $fixture->season_id])
            ->expectsOutput('Disciplina de 2026/2027 (actas registradas, sin sanciones automáticas)')
            ->expectsTable(['Métrica', 'Total'], [
                ['Amarillas con jugador', 1], ['Rojas con jugador', 0], ['Tarjetas sin jugador identificado', 1],
            ])->assertSuccessful();
    }
    $this->artisan('ligahub:discipline-summary', ['season' => $other->season_id])
        ->expectsTable(['Métrica', 'Total'], [
            ['Amarillas con jugador', 0], ['Rojas con jugador', 0], ['Tarjetas sin jugador identificado', 1],
        ])->assertSuccessful();
    expect(sprintFourDatabaseSnapshot())->toBe($before);
});

it('returns zero metrics for empty reporting seasons', function (string $command) {
    $season = sprintFourEndedSeason();
    $before = sprintFourDatabaseSnapshot();
    $this->artisan($command, ['season' => $season->id])->assertSuccessful();
    expect(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['ligahub:activity-summary', 'ligahub:discipline-summary']);

it('finishes only the chosen season and preserves history on repeated executions', function () {
    $season = sprintFourEndedSeason();
    $other = sprintFourEndedSeason();
    $fixture = Fixture::factory()->for($season)->completed()->create();
    $player = Player::factory()->create();
    $fixture->homeTeam->players()->attach($player->id, [
        'season_id' => $season->id, 'squad_number' => 1, 'position' => 'forward',
        'joined_on' => '2026-01-01', 'is_captain' => true,
    ]);
    $event = MatchEvent::create(['fixture_id' => $fixture->id, 'team_id' => $fixture->home_team_id,
        'player_id' => $player->id,
        'type' => 'goal', 'minute' => 10, 'notes' => 'Marcador oficial independiente']);
    $before = sprintFourDatabaseSnapshot();
    $this->artisan('ligahub:complete-season', ['season' => $season->id])
        ->expectsOutput('Temporada finalizada. Histórico conservado.')->assertSuccessful();
    expect($season->fresh()->status)->toBe('completed')->and($other->fresh()->status)->toBe('active');
    $after = sprintFourDatabaseSnapshot();
    unset($before['seasons'], $after['seasons']);
    expect($after)->toBe($before);
    $completed = sprintFourDatabaseSnapshot();
    $this->travel(1)->days();
    $this->artisan('ligahub:complete-season', ['season' => $season->id])
        ->expectsOutput('La temporada ya estaba finalizada. Sin cambios.')->assertSuccessful();
    expect(sprintFourDatabaseSnapshot())->toBe($completed);
    $this->assertDatabaseHas('match_events', ['id' => $event->id]);
});

it('rejects premature or invalid season completion without partial writes', function (string $condition) {
    $season = sprintFourEndedSeason();
    $fixture = Fixture::factory()->for($season)->completed()->create();
    match ($condition) {
        'future' => $season->update(['ends_on' => '2026-04-02']),
        'today' => $season->update(['ends_on' => '2026-04-01']),
        'draft' => $season->update(['status' => 'draft']),
        'empty' => $fixture->delete(),
        'pending' => $fixture->update(['status' => 'scheduled', 'home_score' => null, 'away_score' => null]),
        'missing-score' => $fixture->update(['home_score' => null, 'away_score' => null]),
    };
    $before = sprintFourDatabaseSnapshot();
    $this->artisan('ligahub:complete-season', ['season' => $season->id])->assertFailed();
    expect(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['future', 'today', 'draft', 'empty', 'pending', 'missing-score']);

it('validates season arguments consistently in all four commands', function (string $command, mixed $id) {
    $parameters = ['season' => $id];
    if ($command === 'ligahub:review-matchday') {
        $parameters['matchday'] = 1;
    }
    $before = sprintFourDatabaseSnapshot();
    $this->artisan($command, $parameters)->assertFailed();
    expect(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['ligahub:review-matchday', 'ligahub:activity-summary', 'ligahub:discipline-summary', 'ligahub:complete-season'])
    ->with(['invalid', 0, 999999]);

it('does not report or finalize a soft-deleted season or competition', function (string $command, string $retired) {
    $season = sprintFourEndedSeason();
    if ($retired === 'season') {
        $season->delete();
    } else {
        $season->competition->delete();
    }
    $parameters = ['season' => $season->id];
    if ($command === 'ligahub:review-matchday') {
        $parameters['matchday'] = 1;
    }
    $before = sprintFourDatabaseSnapshot();
    $this->artisan($command, $parameters)->expectsOutput('La temporada no existe o su competición está retirada.')->assertFailed();
    expect(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['ligahub:review-matchday', 'ligahub:activity-summary', 'ligahub:discipline-summary', 'ligahub:complete-season'])
    ->with(['season', 'competition']);
