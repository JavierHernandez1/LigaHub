<?php

use App\Models\Fixture;
use App\Models\Team;
use App\Models\User;

describe('Sprint 3 - FixturePolicy over HTTP', function () {
    it('allows the assigned referee and the organizing roles to read the squads', function (string $role) {
        $referee = User::factory()->create(['role' => 'referee']);
        $fixture = Fixture::factory()->create(['referee_id' => $referee->id]);
        $user = $role === 'referee' ? $referee : User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get(route('fixtures.squads', $fixture))
            ->assertOk()->assertSeeText('Plantillas del encuentro')
            ->assertSeeText($fixture->homeTeam->name)->assertSeeText($fixture->awayTeam->name);
    })->with(['referee', 'organizer', 'admin']);

    it('denies a fan on the same operation even when they type or manipulate the URL', function () {
        $referee = User::factory()->create(['role' => 'referee']);
        $fixture = Fixture::factory()->create(['referee_id' => $referee->id]);
        $fan = User::factory()->create(['role' => 'fan']);
        $this->actingAs($referee)->get(route('fixtures.show', $fixture))
            ->assertOk()->assertSeeText('Consultar plantillas');
        $this->actingAs($fan)->get(route('fixtures.show', $fixture))
            ->assertOk()->assertDontSeeText('Consultar plantillas');
        $this->get('/fixtures/'.$fixture->id.'/squads')->assertForbidden();
        $this->get(route('fixtures.squads', [$fixture, 'role' => 'referee', 'referee_id' => $fan->id]))
            ->assertForbidden();
        expect($fixture->fresh()->referee_id)->toBe($referee->id);
    });

    it('redirects an unauthenticated request to login and returns 404 for an unknown fixture', function () {
        $fixture = Fixture::factory()->create();
        $this->get(route('fixtures.squads', $fixture))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'organizer']))
            ->get('/fixtures/999999/squads')->assertNotFound();
    });

    it('revokes access when the referee assignment changes', function () {
        $referee = User::factory()->create(['role' => 'referee']);
        $replacement = User::factory()->create(['role' => 'referee']);
        $fixture = Fixture::factory()->create(['referee_id' => $referee->id]);
        $this->actingAs($referee)->get(route('fixtures.squads', $fixture))->assertOk();
        $fixture->update(['referee_id' => $replacement->id]);
        $this->get(route('fixtures.squads', $fixture))->assertForbidden();
        $this->actingAs($replacement)->get(route('fixtures.squads', $fixture))->assertOk();
    });

    it('limits a coach to the participating team they manage', function () {
        $coach = User::factory()->create(['role' => 'coach']);
        $unrelated = Fixture::factory()->create();
        $managed = Team::factory()->create();
        $managed->coaches()->attach($coach);
        $fixture = Fixture::factory()->create(['home_team_id' => $managed->id]);
        $this->actingAs($coach)->get(route('fixtures.squads', $fixture))->assertOk()
            ->assertSeeText($managed->name)->assertDontSeeText($fixture->awayTeam->name);
        $this->get(route('fixtures.squads', $unrelated))->assertForbidden();
    });
})->group('sprint3');
