<?php

use App\Livewire\CompetitionManager;
use App\Models\Competition;
use App\Models\Season;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('performs the complete competition lifecycle and preserves seasons', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $component = Livewire::actingAs($admin)->test(CompetitionManager::class)->call('create')
        ->set('data.name', 'Copa Livewire')->set('data.type', 'cup')->call('save')->assertHasNoErrors()
        ->assertSee('Registro guardado correctamente.');
    $record = Competition::where('slug', 'copa-livewire')->firstOrFail();
    $season = Season::factory()->for($record)->create();
    $component->call('inspect', $record->id)->assertSet('mode', 'view')->assertSee('Ver temporadas')
        ->call('edit', $record->id)->set('data.name', 'Copa editada')->call('save')->assertHasNoErrors();
    expect($record->fresh()->name)->toBe('Copa editada');
    $component->call('confirmRetirement', $record->id)->assertSee('Confirmar retirada')->call('retire')
        ->assertSee('Registro retirado. Se conserva su histórico.');
    $this->assertSoftDeleted($record);
    $this->assertDatabaseHas('seasons', ['id' => $season->id, 'competition_id' => $record->id]);
});

it('validates creates and updates without corrupting data', function () {
    $record = Competition::factory()->create(['slug' => 'ocupado']);
    $component = Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(CompetitionManager::class)
        ->call('create')->set('data.name', '')->set('data.type', 'invalid')->call('save')->assertHasErrors(['name', 'type'])
        ->assertSee('Introduce el nombre');
    expect(Competition::count())->toBe(1);
    $component->call('edit', $record->id)->set('data.name', '')->call('save')->assertHasErrors('name');
    expect($record->fresh()->name)->toBe($record->name);
    $component->call('create')->set('data.name', 'Otra')->set('data.slug', 'ocupado')->call('save')->assertHasErrors('slug');
});

it('searches filters and resets pagination', function () {
    Competition::factory()->count(12)->create(['name' => 'Liga ejemplo', 'type' => 'league']);
    $cup = Competition::factory()->create(['name' => 'Copa visible', 'type' => 'cup']);
    Season::factory()->for($cup)->create(['status' => 'active', 'starts_on' => today(), 'ends_on' => today()->addMonth()]);
    Livewire::actingAs(User::factory()->create())->test(CompetitionManager::class)
        ->call('setPage', 2)->set('search', 'Copa visible')->assertSet('paginators.page', 1)
        ->assertSee('Copa visible')->assertDontSee('Liga ejemplo')
        ->set('type', 'league')->assertSee('No hay competiciones')
        ->set('type', 'cup')->set('active', true)->assertSee('Copa visible');
});

it('allows organizer editing but not retirement', function () {
    $record = Competition::factory()->create();
    $organizer = User::factory()->create(['role' => 'organizer']);
    Livewire::actingAs($organizer)->test(CompetitionManager::class)->call('edit', $record->id)
        ->set('data.name', 'Cambio autorizado')->call('save')->assertHasNoErrors()
        ->call('confirmRetirement', $record->id)->assertForbidden();
    expect($record->fresh()->name)->toBe('Cambio autorizado');
});

it('refuses direct administrative actions for unprivileged roles', function (string $role, string $action) {
    $record = Competition::factory()->create();
    $component = Livewire::actingAs(User::factory()->create(['role' => $role]))->test(CompetitionManager::class);
    $action === 'save' ? $component->call($action)->assertForbidden() : $component->call($action, $record->id)->assertForbidden();
    expect(Competition::count())->toBe(1);
})->with(['fan', 'coach', 'referee', 'player'])->with(['edit', 'confirmRetirement', 'save']);

it('blocks missing ids and unconfirmed retirement', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Livewire::actingAs($admin)->test(CompetitionManager::class)->call('edit', 999999)->assertNotFound();
    Livewire::actingAs($admin)->test(CompetitionManager::class)->call('retire')->assertStatus(422);
});

it('protects the editor identity from payload tampering', function () {
    $this->expectException(CannotUpdateLockedPropertyException::class);
    Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(CompetitionManager::class)->set('recordId', 999);
});

it('requires authentication on the management page', function () {
    $this->get(route('manage.competitions'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('manage.competitions'))->assertOk();
});
