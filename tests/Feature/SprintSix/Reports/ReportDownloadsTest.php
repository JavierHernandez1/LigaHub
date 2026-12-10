<?php

use App\Models\Competition;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use App\Services\Reports\ReportData;

beforeEach(function () {
    $this->seed();
});

it('downloads a real authorized PDF with private headers and no domain writes', function (string $report) {
    $season = Season::firstOrFail();
    $team = Fixture::where('season_id', $season->id)->firstOrFail()->homeTeam;
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $before = sprintFourDatabaseSnapshot();
    $response = $this->get(route('reports.download', ['report' => $report, 'competition' => $season->competition_id,
        'season' => $season->id, ...($report === 'squad' ? ['team' => $team->id] : [])]))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $response->assertDownload($report === 'calendar' ? 'calendario-temporada-'.$season->id.'.pdf'
        : 'plantilla-equipo-'.$team->id.'-temporada-'.$season->id.'.pdf');
    expect(str_starts_with($response->getContent(), '%PDF-'))->toBeTrue()
        ->and($response->getContent())->toContain('%%EOF')
        ->and($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['calendar', 'squad']);

it('keeps schedule filters isolated and matches the existing calendar source', function () {
    $season = Season::firstOrFail();
    $other = Season::factory()->create();
    Fixture::factory()->for($other)->completed()->create();
    $fixture = Fixture::where('season_id', $season->id)->where('matchday', 1)->firstOrFail();
    $fixture->homeTeam->delete();
    $filters = ['competition' => $season->competition_id, 'season' => $season->id, 'matchday' => 1,
        'from' => '2026-09-12', 'until' => '2026-09-12', 'status' => 'completed', 'team' => $fixture->home_team_id];
    $data = app(ReportData::class)->build(User::where('role', 'fan')->firstOrFail(), 'calendar', $filters);
    expect($data['fixtures']->pluck('id')->all())->toBe([$fixture->id])
        ->and($data['fixtures']->first()->homeTeam->name)->toBe($fixture->homeTeam->name);
});

it('preserves historical roster dates and excludes other team and season memberships', function () {
    $season = Season::firstOrFail();
    $team = Team::firstOrFail();
    $member = $team->squadMemberships()->firstOrFail();
    $member->update(['left_on' => '2027-01-01']);
    $otherSeason = Season::factory()->create();
    $otherTeam = Team::factory()->create();
    $otherTeam->players()->attach($member->player_id, ['season_id' => $otherSeason->id,
        'squad_number' => 1, 'position' => 'defender', 'joined_on' => $otherSeason->starts_on]);
    $member->player->delete();
    $team->delete();
    $data = app(ReportData::class)->build(User::where('role', 'admin')->firstOrFail(), 'squad',
        ['competition' => $season->competition_id, 'season' => $season->id, 'team' => $team->id]);
    expect($data['members'])->toHaveCount(6)
        ->and($data['members']->firstWhere('id', $member->id)->player->id)->toBe($member->player_id)
        ->and($data['members']->firstWhere('id', $member->id)->left_on->toDateString())->toBe('2027-01-01');
    $html = view('reports.squad', $data)->render();
    expect($html)->toContain('Baja registrada')->not->toContain($otherTeam->name, $member->player->document_number, '@ligahub.test');
});

it('allows a coach only the roster of the assigned team', function () {
    $season = Season::firstOrFail();
    $coach = User::where('role', 'coach')->firstOrFail();
    $assigned = Team::managedBy($coach)->firstOrFail();
    $other = Team::whereKeyNot($assigned->id)->firstOrFail();
    $this->actingAs($coach)->get(route('reports.download', ['report' => 'squad', 'competition' => $season->competition_id,
        'season' => $season->id, 'team' => $assigned->id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('reports.download', ['report' => 'squad', 'competition' => $season->competition_id,
        'season' => $season->id, 'team' => $other->id]))->assertForbidden();
});

it('does not grant private roster downloads to referees fans or players', function (string $role) {
    $season = Season::firstOrFail();
    $this->actingAs(User::where('role', $role)->firstOrFail())
        ->get(route('reports.download', ['report' => 'squad', 'competition' => $season->competition_id,
            'season' => $season->id, 'team' => Team::firstOrFail()->id]))->assertForbidden();
})->with(['referee', 'fan', 'player']);

it('checks resource membership invalid filters and unsupported report names', function () {
    $season = Season::firstOrFail();
    $competition = Competition::factory()->create();
    $this->actingAs(User::where('role', 'admin')->firstOrFail());
    $this->getJson(route('reports.download', ['report' => 'calendar', 'competition' => $competition->id, 'season' => $season->id]))->assertNotFound();
    $this->getJson(route('reports.download', ['report' => 'calendar', 'competition' => $season->competition_id, 'season' => 99999]))
        ->assertUnprocessable()->assertJsonValidationErrors('season');
    $this->getJson(route('reports.download', ['report' => 'calendar', 'competition' => $season->competition_id, 'season' => $season->id,
        'from' => '2026-09-14', 'until' => '2026-09-12', 'status' => 'invalid', 'matchday' => 0]))
        ->assertUnprocessable()->assertJsonValidationErrors(['until', 'status', 'matchday']);
    $this->get('/reports/../../.env')->assertNotFound();
    $this->get('/reports/arbitrary-view')->assertNotFound();
});

it('rejects a team unrelated to the selected season', function () {
    $season = Season::firstOrFail();
    $this->actingAs(User::where('role', 'admin')->firstOrFail())
        ->getJson(route('reports.download', ['report' => 'squad', 'competition' => $season->competition_id,
            'season' => $season->id, 'team' => Team::factory()->create()->id]))
        ->assertUnprocessable()->assertJsonValidationErrors('team');
});

it('returns a real PDF for an empty calendar and roster', function (string $report) {
    $season = Season::factory()->create();
    $fixture = Fixture::factory()->for($season)->create();
    $filters = ['report' => $report, 'competition' => $season->competition_id, 'season' => $season->id,
        ...($report === 'squad' ? ['team' => $fixture->home_team_id] : ['status' => 'completed'])];
    $response = $this->actingAs(User::where('role', 'admin')->firstOrFail())->get(route('reports.download', $filters))->assertOk();
    expect(str_starts_with($response->getContent(), '%PDF-'))->toBeTrue();
})->with(['calendar', 'squad']);

it('requires login for both reports and the center', function () {
    $this->get(route('reports.index'))->assertRedirect(route('login'));
    $this->get('/reports/calendar')->assertRedirect(route('login'));
    $this->get('/reports/squad')->assertRedirect(route('login'));
});
