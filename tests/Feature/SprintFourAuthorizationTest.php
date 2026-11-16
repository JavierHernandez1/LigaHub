<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\PlayerTeam;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintFourAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_referee_only_records_the_results_of_assigned_matches(): void
    {
        $this->seed();
        $assigned = Fixture::whereNotNull('referee_id')->firstOrFail();
        $unassigned = Fixture::whereNull('referee_id')->firstOrFail();
        $score = ['home_score' => 0, 'away_score' => 1];
        $this->patch(route('fixtures.result', $assigned), $score)->assertRedirect(route('login'));
        $this->actingAs($assigned->referee);
        $this->get(route('fixtures.index', ['mine' => 1]))->assertOk()
            ->assertSee(route('fixtures.show', $assigned))->assertDontSee(route('fixtures.show', $unassigned));
        $this->get(route('fixtures.show', $assigned))->assertOk()->assertSeeText('Registrar resultado');
        $this->get(route('fixtures.show', $unassigned))->assertOk()->assertDontSeeText('Registrar resultado');
        $this->get(route('fixtures.squads', $unassigned))->assertForbidden();
        $this->patch(route('fixtures.result', $unassigned), $score)->assertForbidden();
        $this->assertSame($unassigned->home_score, $unassigned->fresh()->home_score);
        $this->patch(route('fixtures.result', $assigned), ['home_score' => 0])->assertSessionHasErrors('away_score');
        $this->patch(route('fixtures.result', $assigned), [
            ...$score, 'referee_id' => null, 'status' => 'cancelled', 'matchday' => 99,
        ])->assertRedirect(route('fixtures.show', $assigned));
        $this->assertDatabaseHas('fixtures', [
            'id' => $assigned->id, ...$score, 'status' => 'completed',
            'referee_id' => $assigned->referee_id, 'matchday' => $assigned->matchday,
        ]);
        $assigned->update(['status' => 'postponed']);
        $this->patch(route('fixtures.result', $assigned), $score)->assertForbidden();
    }

    public function test_coach_can_manage_only_the_squad_of_an_assigned_team(): void
    {
        $this->seed();
        $coach = User::withRole('coach')->firstOrFail();
        $fixture = Fixture::whereNotNull('referee_id')->firstOrFail();
        $team = $fixture->homeTeam;
        $other = $fixture->awayTeam;
        $member = $team->squadMemberships()->orderBy('squad_number')->firstOrFail();
        $otherMember = $other->squadMemberships()->firstOrFail();
        $season = Season::firstOrFail();
        $this->actingAs($coach);
        $this->get(route('teams.index'))->assertOk()->assertSeeText($team->name)->assertDontSeeText($other->name);
        $this->get(route('fixtures.squads', $fixture))->assertOk()->assertSeeText($team->name)->assertDontSeeText($other->name);
        $this->get(route('teams.show', $other))->assertForbidden();
        $this->get(route('teams.show', $team))->assertOk()->assertSeeText('Inscribir jugador');
        $this->get(route('teams.squad.create', $team))->assertOk()->assertSeeText('Fecha de alta');

        $data = [
            'first_name' => 'Alex', 'last_name' => 'Demo', 'season_id' => $season->id,
            'joined_on' => $season->starts_on->toDateString(), 'squad_number' => 17, 'position' => 'defender',
        ];
        $this->post(route('teams.squad.store', $other), $data)->assertForbidden();
        $this->post(route('teams.squad.store', $team), [...$data, 'squad_number' => $member->squad_number])
            ->assertSessionHasErrors('squad_number');
        $this->post(route('teams.squad.store', $team), [...$data, 'joined_on' => '2025-01-01'])
            ->assertSessionHasErrors('joined_on');
        $this->assertDatabaseCount('players', 24);
        $this->post(route('teams.squad.store', $team), [...$data, 'team_id' => $other->id])
            ->assertRedirect(route('teams.show', $team));
        $new = PlayerTeam::where('squad_number', 17)->firstOrFail();
        $this->assertEquals($team->id, $new->team_id);

        $change = ['squad_number' => 18, 'position' => 'forward', 'left_on' => '2026-12-03'];
        $this->patch(route('teams.squad.update', [$other, $otherMember]), $change)->assertForbidden();
        $this->patch(route('teams.squad.update', [$team, $otherMember]), $change)->assertNotFound();
        $this->get(route('teams.squad.edit', [$team, $new]))->assertOk()->assertSee('value="17"', false);
        $this->patch(route('teams.squad.update', [$team, $new]), $change)->assertRedirect(route('teams.show', $team));
        $this->assertSame('2026-12-03', $new->fresh()->left_on->toDateString());
        $this->assertEquals(18, $new->fresh()->squad_number);
        $scorer = $team->squadMemberships()->whereIn('player_id', $fixture->events()->where('type', 'goal')->pluck('player_id'))->firstOrFail();
        $this->patch(route('teams.squad.update', [$team, $scorer]), [
            'squad_number' => $scorer->squad_number, 'position' => $scorer->position, 'left_on' => '2026-09-05',
        ])->assertSessionHasErrors('left_on');
        $this->assertNull($scorer->fresh()->left_on);
    }

    public function test_admin_controls_coach_assignments_and_only_player_can_view_own_profile(): void
    {
        $this->seed();
        $coach = User::withRole('coach')->firstOrFail();
        $player = User::withRole('player')->firstOrFail();
        $own = $player->player;
        $otherProfile = Player::whereKeyNot($own->id)->firstOrFail();
        $team = Team::whereDoesntHave('coaches')->firstOrFail();

        $this->actingAs($player)->get(route('players.show', $own))->assertOk()->assertSeeText('Afiliaciones');
        $this->get(route('players.show', $otherProfile))->assertForbidden();
        $this->patch(route('players.account', $own), ['user_id' => null])->assertForbidden();
        $this->actingAs($coach)->post(route('teams.coaches.store', $team), ['user_id' => $coach->id])->assertForbidden();

        $this->actingAs(User::withRole('admin')->firstOrFail());
        $this->get(route('teams.show', $team))->assertOk()->assertSeeText('Asignar responsable');
        $this->post(route('teams.coaches.store', $team), ['user_id' => $player->id])->assertSessionHasErrors('user_id');
        $this->post(route('teams.coaches.store', $team), ['user_id' => $coach->id])->assertSessionHasNoErrors();
        $this->actingAs($coach)->get(route('teams.show', $team))->assertOk();
        $this->actingAs(User::withRole('admin')->firstOrFail());
        $this->delete(route('teams.coaches.destroy', [$team, $coach]))->assertSessionHasNoErrors();
        $this->get(route('players.show', $otherProfile))->assertOk()->assertSeeText('Guardar cuenta');
        $this->patch(route('players.account', $otherProfile), ['user_id' => $player->id])->assertSessionHasErrors('user_id');
        $this->patch(route('players.account', $own), ['user_id' => null])->assertSessionHasNoErrors();
        $this->patch(route('players.account', $otherProfile), ['user_id' => $player->id])->assertSessionHasNoErrors();
        $this->actingAs($coach)->get(route('teams.show', $team))->assertForbidden();
        $this->actingAs($player)->get(route('players.show', $otherProfile))->assertOk();
        $this->get(route('players.show', $own))->assertForbidden();
    }
}
