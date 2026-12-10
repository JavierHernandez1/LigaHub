<?php

use App\Livewire\PlayerManager;
use App\Models\Player;
use App\Models\PlayerTeam;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use Livewire\Livewire;

it('creates reads and edits player data without changing accounts or affiliations', function () {
    $component = Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(PlayerManager::class)
        ->call('create')->set('data.first_name', 'Alex')->set('data.last_name', 'Livewire')
        ->set('data.birth_date', '2000-01-02')->set('data.user_id', 999)->call('save')->assertHasNoErrors();
    $player = Player::where('last_name', 'Livewire')->firstOrFail();
    expect($player->user_id)->toBeNull()->and(User::count())->toBe(1);
    $component->call('inspect', $player->id)->assertSee('Ver ficha y afiliaciones')
        ->call('edit', $player->id)->assertSet('data.birth_date', '2000-01-02')
        ->set('data.last_name', 'Actualizado')->call('save')->assertHasNoErrors();
    expect($player->fresh()->last_name)->toBe('Actualizado')->and(PlayerTeam::count())->toBe(0);
});

it('preserves match events affiliations and linked accounts after retirement', function () {
    $this->seed();
    $player = Player::whereHas('events')->firstOrFail();
    $membership = $player->squadMemberships()->firstOrFail();
    $event = $player->events()->firstOrFail();
    Livewire::actingAs(User::where('role', 'admin')->firstOrFail())->test(PlayerManager::class)
        ->call('confirmRetirement', $player->id)->call('retire')->assertHasNoErrors();
    $this->assertSoftDeleted($player);
    expect($membership->fresh()->player->id)->toBe($player->id)->and($event->fresh()->player->id)->toBe($player->id);
    $teamName = $membership->team->name;
    $membership->team->delete();
    expect($membership->fresh()->team->name)->toBe($teamName);
});

it('rejects invalid personal fields and duplicate documents in creates and edits', function () {
    $existing = Player::factory()->create(['document_number' => 'DEMO-UNICO']);
    $component = Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(PlayerManager::class)
        ->call('create')->set('data.birth_date', '2099-01-01')->set('data.preferred_foot', 'bad')->call('save')
        ->assertHasErrors(['first_name', 'last_name', 'birth_date', 'preferred_foot']);
    expect(Player::count())->toBe(1);
    $component->call('create')->set('data.first_name', 'Otro')->set('data.last_name', 'Jugador')
        ->set('data.document_number', 'DEMO-UNICO')->call('save')->assertHasErrors('document_number');
    $component->call('edit', $existing->id)->set('data.last_name', '')->call('save')->assertHasErrors('last_name');
    expect($existing->fresh()->last_name)->toBe($existing->last_name);
});

it('filters affiliations in the same team and season rather than different pivot rows', function () {
    $this->seed();
    $season = Season::firstOrFail();
    $player = Player::whereHas('squadMemberships')->firstOrFail();
    $member = $player->squadMemberships()->firstOrFail();
    $other = Season::factory()->create();
    $otherTeam = Team::factory()->create();
    $otherTeam->players()->attach($player->id, ['season_id' => $other->id, 'squad_number' => 1, 'position' => 'forward', 'joined_on' => $other->starts_on]);
    Livewire::actingAs(User::where('role', 'admin')->firstOrFail())->test(PlayerManager::class)
        ->set('search', $player->last_name)->set('team', (string) $member->team_id)->set('season', (string) $season->id)
        ->assertSee($player->last_name)->set('season', (string) $other->id)->assertSee('No hay jugadores');
});

it('resets pagination when searching players', function () {
    Player::factory()->count(12)->create(['last_name' => 'Otros']);
    Player::factory()->create(['last_name' => 'Especial']);
    Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(PlayerManager::class)
        ->call('setPage', 2)->set('search', 'Especial')->assertSet('paginators.page', 1)->assertSee('Especial')->assertDontSee('Otros');
});

it('denies the entire administrative component to non admins while retaining own profile rules', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $this->actingAs($user)->get(route('manage.players'))->assertForbidden();
    Livewire::actingAs($user)->test(PlayerManager::class)->assertForbidden();
})->with(['organizer', 'coach', 'referee', 'fan', 'player']);

it('requires a login for player management', function () {
    $this->get(route('manage.players'))->assertRedirect(route('login'));
});
