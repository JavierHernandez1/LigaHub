<?php

use App\Livewire\ReportCenter;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\User;
use App\Services\Reports\ReportData;
use Livewire\Livewire;

it('aggregates actual scores activity and cards without mixing seasons or inventing points', function () {
    $this->seed();
    $season = Season::firstOrFail();
    $first = Fixture::where('season_id', $season->id)->firstOrFail();
    $other = Season::factory()->create();
    Fixture::factory()->for($other)->completed()->create(['home_team_id' => $first->home_team_id, 'home_score' => 99, 'away_score' => 98]);
    Fixture::factory()->for($season)->create(['home_team_id' => $first->home_team_id, 'away_team_id' => $first->away_team_id,
        'matchday' => 3, 'status' => 'cancelled', 'home_score' => 9, 'away_score' => 9]);
    Fixture::factory()->for($season)->create(['home_team_id' => $first->home_team_id, 'away_team_id' => $first->away_team_id,
        'matchday' => 4, 'status' => 'completed']);
    $admin = User::where('role', 'admin')->firstOrFail();
    $before = sprintFourDatabaseSnapshot();
    $data = app(ReportData::class)->build($admin, 'season', ['competition' => $season->competition_id, 'season' => $season->id]);
    expect($data['summary']['Partidos'])->toBe(6)->and($data['summary']['Jugadores afiliados'])->toBe(24)
        ->and($data['summary']['Programados'])->toBe(2)->and($data['summary']['Cancelados'])->toBe(1)
        ->and($data['summary']['Finalizados con marcador incompleto'])->toBe(1)
        ->and($data['activity']->firstWhere('id', $first->home_team_id)['goals_for'])->toBe(2)
        ->and($data['activity']->firstWhere('id', $first->home_team_id)['goals_against'])->toBe(1)
        ->and($data['discipline']['totals']['Amarillas con jugador'])->toBe(1)
        ->and($data['fixtures']->every(fn ($fixture) => $fixture->season_id === $season->id && $fixture->status === 'completed'))->toBeTrue()
        ->and(sprintFourDatabaseSnapshot())->toBe($before);
});

it('renders a real multi section PDF for an authorized organizer', function () {
    $this->seed();
    $season = Season::firstOrFail();
    $this->actingAs(User::where('role', 'organizer')->firstOrFail());
    $before = sprintFourDatabaseSnapshot();
    $response = $this->get(route('reports.download', ['report' => 'season', 'competition' => $season->competition_id, 'season' => $season->id]))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload('informe-general-temporada-'.$season->id.'.pdf');
    expect(str_starts_with($response->getContent(), '%PDF-'))->toBeTrue()->and($response->getContent())->toContain('%%EOF')
        ->and(sprintFourDatabaseSnapshot())->toBe($before);
});

it('denies the general report to unprivileged roles including manipulated Livewire selection', function (string $role) {
    $this->seed();
    $season = Season::firstOrFail();
    $this->actingAs(User::where('role', $role)->firstOrFail())
        ->get(route('reports.download', ['report' => 'season', 'competition' => $season->competition_id, 'season' => $season->id]))->assertForbidden();
    Livewire::test(ReportCenter::class)->set('report', 'season')
        ->set('competition', (string) $season->competition_id)->set('season', (string) $season->id)->call('generate')->assertForbidden();
})->with(['coach', 'referee', 'player', 'fan']);

it('generates an empty general report and rejects irrelevant filters', function () {
    $season = Season::factory()->create();
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->get(route('reports.download', ['report' => 'season', 'competition' => $season->competition_id, 'season' => $season->id]))->assertOk();
    $this->getJson(route('reports.download', ['report' => 'season', 'competition' => $season->competition_id, 'season' => $season->id, 'from' => '2026-01-01']))
        ->assertUnprocessable()->assertJsonValidationErrors('from');
});
