<?php

use App\Livewire\TeamManager;
use App\Models\Fixture;
use App\Models\Team;
use App\Models\User;
use Livewire\Livewire;

it('creates reads updates and retires a team without breaking historical matches', function () {
    $component = Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(TeamManager::class)
        ->call('create')->set('data.name', 'Atlético Livewire')->set('data.city', 'Madrid')->call('save')->assertHasNoErrors();
    $team = Team::where('slug', 'atletico-livewire')->firstOrFail();
    $fixture = Fixture::factory()->create(['home_team_id' => $team->id]);
    $component->call('inspect', $team->id)->assertSee('Ver plantilla y responsables')
        ->call('edit', $team->id)->set('data.city', 'Getafe')->call('save')->assertHasNoErrors()
        ->call('confirmRetirement', $team->id)->call('retire')->assertHasNoErrors();
    $this->assertSoftDeleted($team);
    expect($fixture->fresh()->homeTeam->name)->toBe('Atlético Livewire');
    expect(Team::withTrashed()->findOrFail($team->id)->city)->toBe('Getafe');
});

it('validates team fields unique slugs and venue references on create and update', function () {
    $existing = Team::factory()->create();
    $component = Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(TeamManager::class)->call('create')
        ->set('data.founded_year', 1000)->set('data.venue_id', 999999)->call('save')->assertHasErrors(['name', 'city', 'venue_id', 'founded_year']);
    expect(Team::count())->toBe(1);
    $component->call('create')->set('data.name', 'Duplicado')->set('data.city', 'Madrid')->set('data.slug', $existing->slug)->call('save')->assertHasErrors('slug');
    $component->call('edit', $existing->id)->set('data.city', '')->call('save')->assertHasErrors('city');
    expect($existing->fresh()->city)->toBe($existing->city);
});

it('searches and filters teams with pagination reset', function () {
    Team::factory()->count(12)->create(['name' => 'Equipo genérico', 'city' => 'Madrid']);
    Team::factory()->create(['name' => 'Único Getafe', 'city' => 'Getafe']);
    Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(TeamManager::class)->call('setPage', 2)
        ->set('search', 'Único')->assertSet('paginators.page', 1)->assertSee('Único Getafe')->assertDontSee('Equipo genérico')
        ->set('city', 'Madrid')->assertSee('No hay equipos');
});

it('limits coaches to assigned team consultation and rejects write attempts', function () {
    $coach = User::factory()->create(['role' => 'coach']);
    $team = Team::factory()->create(['name' => 'Equipo propio']);
    $other = Team::factory()->create(['name' => 'Equipo ajeno']);
    $team->coaches()->attach($coach);
    Livewire::actingAs($coach)->test(TeamManager::class)->assertSee('Equipo propio')->assertDontSee('Equipo ajeno')
        ->call('inspect', $team->id)->assertSet('mode', 'view')->call('inspect', $other->id)->assertForbidden();
    Livewire::actingAs($coach)->test(TeamManager::class)->call('edit', $team->id)->assertForbidden();
    Livewire::actingAs($coach)->test(TeamManager::class)->call('save')->assertForbidden();
});

it('does not grant organizer administrative team mutations', function () {
    $team = Team::factory()->create();
    Livewire::actingAs(User::factory()->create(['role' => 'organizer']))->test(TeamManager::class)
        ->call('confirmRetirement', $team->id)->assertForbidden();
    expect($team->fresh()->trashed())->toBeFalse();
});

it('protects management pages from guests and unrelated roles', function (string $role) {
    $this->get(route('manage.teams'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => $role]))->get(route('manage.teams'))->assertForbidden();
})->with(['fan', 'referee', 'player']);
