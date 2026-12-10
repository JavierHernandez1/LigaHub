<?php

use App\Livewire\ReportCenter;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use Livewire\Livewire;

it('validates filters prepares a controlled download and previews calendar data', function () {
    $this->seed();
    $season = Season::firstOrFail();
    Livewire::actingAs(User::where('role', 'fan')->firstOrFail())->test(ReportCenter::class)
        ->call('generate')->assertHasErrors(['competition', 'season'])
        ->set('competition', (string) $season->competition_id)->set('season', (string) $season->id)
        ->call('generate')->assertHasNoErrors()->assertSee('Descargar PDF')->assertSee('Atletico Centro')
        ->set('status', 'completed')->assertSet('downloadUrl', null)
        ->set('from', '2026-09-13')->set('until', '2026-09-12')->assertHasErrors('until');
});

it('clears dependent ids and cannot bypass private report policies', function () {
    $this->seed();
    $season = Season::firstOrFail();
    $other = Season::factory()->create();
    $component = Livewire::actingAs(User::where('role', 'fan')->firstOrFail())->test(ReportCenter::class)
        ->set('competition', (string) $season->competition_id)->set('season', (string) $season->id)
        ->set('competition', (string) $other->competition_id)->assertSet('season', '')->assertSet('team', '');
    $component->set('competition', (string) $season->competition_id)->set('season', (string) $season->id)
        ->set('report', 'squad')->set('team', (string) Team::firstOrFail()->id)->call('generate')->assertForbidden();
});

it('downloads every prepared URL including empty optional filters through real HTTP validation', function (string $report) {
    $this->seed();
    $season = Season::firstOrFail();
    $user = User::where('role', 'admin')->firstOrFail();
    $component = Livewire::actingAs($user)->test(ReportCenter::class)->set('report', $report)
        ->set('competition', (string) $season->competition_id)->set('season', (string) $season->id);
    if ($report === 'squad') {
        $component->set('team', (string) Team::firstOrFail()->id);
    }
    $component->call('generate')->assertHasNoErrors();
    $response = $this->actingAs($user)->get($component->get('downloadUrl'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(str_starts_with($response->getContent(), '%PDF-'))->toBeTrue();
})->with(['calendar', 'squad', 'season']);
