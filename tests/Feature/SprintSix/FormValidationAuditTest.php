<?php

use App\Livewire\CompetitionManager;
use App\Livewire\PlayerManager;
use App\Models\Competition;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use Livewire\Livewire;

it('validates registration before persisting a user', function (array $invalid, string $field) {
    $this->postJson(route('register.store'), [...['name' => 'Nuevo fan', 'email' => 'new@example.test', 'password' => 'password123', 'password_confirmation' => 'password123'], ...$invalid])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('users', 0);
})->with([[['name' => []], 'name'], [['email' => 'not-email'], 'email'], [['password_confirmation' => 'different'], 'password'], [['name' => str_repeat('a', 256)], 'name']]);

it('validates reset credentials before attempting password changes', function () {
    $user = User::factory()->create();
    $hash = $user->password;
    $this->postJson(route('password.update'), ['email' => [], 'token' => [], 'password' => 'short', 'password_confirmation' => 'mismatch'])
        ->assertUnprocessable()->assertJsonValidationErrors(['email', 'token', 'password']);
    expect($user->fresh()->password)->toBe($hash);
});

it('rejects invalid fixture fields without altering the domain', function (array $invalid, string $field) {
    $this->seed();
    $before = sprintFourDatabaseSnapshot();
    $season = Season::firstOrFail();
    $teams = Team::take(2)->get();
    $payload = ['season_id' => $season->id, 'home_team_id' => $teams[0]->id, 'away_team_id' => $teams[1]->id,
        'matchday' => 50, 'date' => $season->starts_on->format('Y-m-d'), 'time' => '20:00', 'status' => 'scheduled'];
    $this->actingAs(User::where('role', 'organizer')->firstOrFail())->postJson(route('fixtures.store'), [...$payload, ...$invalid])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(sprintFourDatabaseSnapshot())->toBe($before);
})->with([[['time' => '25:78'], 'time'], [['season_id' => 999999], 'season_id'], [['matchday' => 0], 'matchday'], [['status' => 'invented'], 'status'], [['home_score' => 2], 'away_score']]);

it('clears a previous success message when a later write fails', function () {
    $component = Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(CompetitionManager::class)
        ->call('create')->set('data.name', 'Primera copa')->call('save')->assertSee('Registro guardado correctamente.');
    $component->call('create')->set('data.name', '')->call('save')->assertHasErrors('name')->assertDontSee('Registro guardado correctamente.');
    expect(Competition::count())->toBe(1);
});

it('validates every field of multi field Livewire filters', function (string $class, string $field, mixed $value) {
    Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test($class)
        ->set($field, $value)->assertHasErrors($field);
})->with([[CompetitionManager::class, 'search', str_repeat('x', 101)],
    [CompetitionManager::class, 'type', 'invalid'],
    [PlayerManager::class, 'team', '999999'], [PlayerManager::class, 'season', 'not-an-id']]);
