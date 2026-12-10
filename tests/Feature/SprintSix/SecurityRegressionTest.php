<?php

use App\Events\FixtureChanged;
use App\Events\FixtureScheduled;
use App\Events\ResultRecorded;
use App\Events\SquadMembershipChanged;
use App\Events\UserJoined;
use App\Livewire\CompetitionManager;
use App\Livewire\PlayerManager;
use App\Livewire\ReportCenter;
use App\Livewire\TeamManager;
use App\Models\Competition;
use App\Models\Fixture;
use App\Models\Player;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use App\Services\Reports\ReportData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

it('rechecks permissions after an editor or retirement confirmation was opened', function (string $component, string $model, string $action) {
    $record = $model::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $editor = Livewire::actingAs($admin)->test($component)->call($action === 'retire' ? 'confirmRetirement' : 'edit', $record->id);
    $admin->forceFill(['role' => 'fan'])->save();
    Livewire::actingAs($admin->fresh());
    $before = $record->fresh()->toArray();
    $editor->call($action)->assertForbidden();
    expect($record->fresh()->toArray())->toBe($before);
})->with([[CompetitionManager::class, Competition::class], [TeamManager::class, Team::class], [PlayerManager::class, Player::class]])
    ->with(['save', 'retire']);

it('never recreates a record retired while its editor was open', function () {
    $team = Team::factory()->create();
    $editor = Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(TeamManager::class)->call('edit', $team->id);
    $team->delete();
    $editor->call('save')->assertNotFound();
    expect(Team::withTrashed()->count())->toBe(1);
});

it('rejects oversized calendar exports before rendering a PDF', function () {
    $season = Season::factory()->create();
    $fixture = Fixture::factory()->for($season)->create(['matchday' => 1]);
    $base = $fixture->getAttributes();
    unset($base['id']);
    $rows = [];
    for ($day = 2; $day <= 501; $day++) {
        $rows[] = [...$base, 'matchday' => $day];
    }
    DB::table('fixtures')->insert($rows);
    $before = sprintFourDatabaseSnapshot();
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->getJson(route('reports.download', ['report' => 'calendar', 'competition' => $season->competition_id, 'season' => $season->id]))
        ->assertUnprocessable()->assertJsonValidationErrors('report');
    unset($before['users']);
    $after = sprintFourDatabaseSnapshot();
    unset($after['users']);
    expect($after)->toBe($before);
});

it('revokes a prepared roster link when coach assignment is removed', function () {
    $this->seed();
    $season = Season::firstOrFail();
    $coach = User::where('role', 'coach')->firstOrFail();
    $team = Team::managedBy($coach)->firstOrFail();
    $center = Livewire::actingAs($coach)->test(ReportCenter::class)->set('report', 'squad')
        ->set('competition', (string) $season->competition_id)->set('season', (string) $season->id)
        ->set('team', (string) $team->id)->call('generate')->assertHasNoErrors();
    $url = $center->get('downloadUrl');
    $team->coaches()->detach($coach);
    $this->actingAs($coach)->get($url)->assertForbidden();
});

it('renders report templates without N plus one queries or business notifications', function (string $report) {
    $this->seed();
    Event::fake([FixtureScheduled::class, FixtureChanged::class, ResultRecorded::class, SquadMembershipChanged::class, UserJoined::class]);
    $season = Season::firstOrFail();
    $data = app(ReportData::class)->build(User::where('role', 'admin')->firstOrFail(), $report,
        ['competition' => $season->competition_id, 'season' => $season->id, ...($report === 'squad' ? ['team' => Team::firstOrFail()->id] : [])]);
    DB::enableQueryLog();
    DB::flushQueryLog();
    view('reports.'.$report, $data)->render();
    expect(DB::getQueryLog())->toBe([]);
    DB::disableQueryLog();
    Event::assertNothingDispatched();
    $this->assertDatabaseCount('mail_deliveries', 0);
    $this->assertDatabaseCount('jobs', 0);
})->with(['calendar', 'squad', 'season']);

it('escapes untrusted report labels instead of loading markup or local resources', function () {
    $this->seed();
    $season = Season::firstOrFail();
    $name = '<img src="file:///private/.env"><script>alert(1)</script>';
    $season->competition->update(['name' => $name]);
    $data = app(ReportData::class)->build(User::where('role', 'admin')->firstOrFail(), 'calendar',
        ['competition' => $season->competition_id, 'season' => $season->id]);
    expect(view('reports.calendar', $data)->render())->toContain('&lt;img')->not->toContain($name);
});
