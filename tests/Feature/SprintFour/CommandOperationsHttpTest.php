<?php

use App\Models\Competition;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

it('runs both fixed commands through authorized web forms', function (string $role, string $operation) {
    $season = Season::factory()->create();
    Fixture::factory()->for($season)->completed()->create(['matchday' => 1]);
    $user = User::factory()->create(['role' => $role]);
    $parameters = [$season->competition, $season];
    $this->actingAs($user)->get(route('competitions.show', $season->competition))
        ->assertOk()->assertSee(route('competitions.seasons.operations.show', $parameters));
    $this->get(route('competitions.seasons.operations.show', $parameters))
        ->assertOk()->assertSee('name="_token"', false)->assertSeeText('Generar resumen')->assertSeeText('Revisar jornada');
    $before = sprintFourDatabaseSnapshot();
    $this->post(route('competitions.seasons.operations.'.$operation, $parameters), $operation === 'review' ? ['matchday' => 1] : [])
        ->assertOk()->assertSeeText('Operación completada')
        ->assertSeeText($operation === 'review' ? 'Jornada apta para cierre' : 'Equipos participantes');
    expect(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['admin', 'organizer'])->with(['activity', 'review']);

it('denies privileged operations before Artisan is called', function (string $role, string $operation) {
    $season = Season::factory()->create();
    Artisan::shouldReceive('call')->never();
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->post(route('competitions.seasons.operations.'.$operation, [$season->competition, $season]), ['matchday' => 1])
        ->assertForbidden();
    $this->get(route('competitions.seasons.operations.show', [$season->competition, $season]))->assertForbidden();
})->with(['fan', 'referee', 'coach', 'player'])->with(['activity', 'review']);

it('requires a session before launching either command', function (string $operation) {
    $season = Season::factory()->create();
    Artisan::shouldReceive('call')->never();
    $this->post(route('competitions.seasons.operations.'.$operation, [$season->competition, $season]), ['matchday' => 1])
        ->assertRedirect(route('login'));
})->with(['activity', 'review']);

it('rejects a season belonging to another competition before calling Artisan', function (string $operation) {
    $season = Season::factory()->create();
    $other = Competition::factory()->create();
    Artisan::shouldReceive('call')->never();
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->post(route('competitions.seasons.operations.'.$operation, [$other, $season]), ['matchday' => 1])->assertNotFound();
})->with(['activity', 'review']);

it('validates matchday parameters before invoking Artisan', function (array $input) {
    $season = Season::factory()->create();
    Fixture::factory()->create(['matchday' => 1]);
    Artisan::shouldReceive('call')->never();
    $this->actingAs(User::factory()->create(['role' => 'organizer']))
        ->postJson(route('competitions.seasons.operations.review', [$season->competition, $season]), $input)
        ->assertUnprocessable()->assertJsonValidationErrors('matchday');
})->with([[[]], [['matchday' => 'bad']], [['matchday' => 0]], [['matchday' => 65536]], [['matchday' => 1]]]);

it('does not accept matchday in an activity request', function () {
    $season = Season::factory()->create();
    Artisan::shouldReceive('call')->never();
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->postJson(route('competitions.seasons.operations.activity', [$season->competition, $season]), ['matchday' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('matchday');
});

it('returns invalid browser submissions to the GET form even after a POST result', function () {
    $season = Season::factory()->create();
    $parameters = [$season->competition, $season];
    Artisan::shouldReceive('call')->never();
    $this->actingAs(User::factory()->create(['role' => 'organizer']))
        ->from(route('competitions.seasons.operations.activity', $parameters))
        ->post(route('competitions.seasons.operations.review', $parameters), ['matchday' => 999])
        ->assertRedirect(route('competitions.seasons.operations.show', $parameters))->assertSessionHasErrors('matchday');
    $this->withCookie(config('session.cookie'), session()->getId());
    $this->get(route('competitions.seasons.operations.show', $parameters))->assertOk()
        ->assertSee('value="999"', false)->assertSee('id="matchday-error"', false);
});

it('passes only controlled route identifiers to the named command', function (string $operation, string $command) {
    $season = Season::factory()->create();
    Fixture::factory()->for($season)->completed()->create(['matchday' => 2]);
    $expected = ['season' => $season->id];
    if ($operation === 'review') {
        $expected['matchday'] = 2;
    }
    Artisan::shouldReceive('call')->once()->with($command, $expected, Mockery::type(BufferedOutput::class))
        ->andReturnUsing(function ($name, $parameters, BufferedOutput $output): int {
            $output->writeln('Resultado verificado');

            return 0;
        });
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->post(route('competitions.seasons.operations.'.$operation, [$season->competition, $season]), [
            ...($operation === 'review' ? ['matchday' => 2] : []), 'command' => 'migrate:fresh', 'season' => 99999,
        ])->assertOk()->assertSeeText('Resultado verificado');
})->with([['activity', 'ligahub:activity-summary'], ['review', 'ligahub:review-matchday']]);

it('never presents a failed command as success or leaks its exception', function (string $operation, bool $throws) {
    $season = Season::factory()->create();
    Fixture::factory()->for($season)->completed()->create(['matchday' => 1]);
    $user = User::factory()->create(['role' => 'organizer']);
    $before = sprintFourDatabaseSnapshot();
    $expectation = Artisan::shouldReceive('call')->once();
    if ($throws) {
        $expectation->andThrow(new RuntimeException('private-command-detail'));
    } else {
        $expectation->andReturn(1);
    }
    $this->actingAs($user)
        ->post(route('competitions.seasons.operations.'.$operation, [$season->competition, $season]), $operation === 'review' ? ['matchday' => 1] : [])
        ->assertUnprocessable()->assertSeeText('La operación no se ha completado')
        ->assertDontSeeText('Operación completada')->assertDontSeeText('private-command-detail');
    expect(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['activity', 'review'])->with([false, true]);

it('shows a real domain failure without changing the pending fixture', function () {
    $season = Season::factory()->create();
    Fixture::factory()->for($season)->create(['matchday' => 1]);
    $user = User::factory()->create(['role' => 'organizer']);
    $before = sprintFourDatabaseSnapshot();
    $this->actingAs($user)
        ->post(route('competitions.seasons.operations.review', [$season->competition, $season]), ['matchday' => 1])
        ->assertUnprocessable()->assertSeeText('La operación no se ha completado')->assertDontSeeText('Operación completada');
    expect(sprintFourDatabaseSnapshot())->toBe($before);
});
