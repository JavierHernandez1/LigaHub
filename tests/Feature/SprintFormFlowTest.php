<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Fixture;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintFormFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_follow_panel_links_and_correct_a_competition_form(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $this->followingRedirects()->post(route('login.store'), ['email' => $organizer->email, 'password' => 'password'])
            ->assertOk()->assertSee(route('competitions.index'));
        $this->get(route('competitions.index'))->assertSee(route('competitions.create'));
        $form = $this->get(route('competitions.create'))->assertOk()->assertSeeText('Nombre')
            ->assertSeeText('Tipo de competición')->assertSeeText('Torneo');
        $this->assertSame(1, substr_count($form->getContent(), 'id="name"'));
        $invalid = $this->from(route('competitions.create'))->post(route('competitions.store'), [
            'name' => ['unexpected'], 'type' => 'cup', 'description' => str_repeat('x', 10001),
        ])->assertSessionHasErrors(['name', 'description']);
        $invalid->assertRedirect(route('competitions.create'));
        $this->withCookie(config('session.cookie'), session()->getId());
        $correctable = $this->get(route('competitions.create'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<p id="name-error"[^>]*>[^<]+<\/p>/', $correctable);
        $this->assertStringContainsString('aria-describedby="name-error"', $correctable);
        $this->assertMatchesRegularExpression('/<option\s+value="cup"\s+selected\s*>\s*Copa/', $correctable);
        $this->assertDatabaseCount('competitions', 0);
        $this->followingRedirects()->post(route('competitions.store'), ['name' => 'Copa de Barrio', 'type' => 'cup'])
            ->assertOk()->assertSeeText('Copa de Barrio');
        $competition = Competition::firstOrFail();
        $this->assertSame('copa-de-barrio', $competition->slug);
        $this->get(route('competitions.edit', $competition))->assertOk()->assertSee('value="Copa de Barrio"', false);
        $this->put(route('competitions.update', $competition), ['name' => 'Copa de Barrio', 'type' => 'tournament', 'slug' => 'copa-barrio'])
            ->assertRedirect(route('competitions.show', $competition));
        $this->assertSame('copa-barrio', $competition->fresh()->slug);
    }

    public function test_fixture_policy_controls_http_writes_and_squad_access(): void
    {
        $this->seed();
        $fixture = Fixture::orderBy('scheduled_at')->firstOrFail();
        $this->get(route('fixtures.index'))->assertRedirect(route('login'));
        $this->actingAs(User::where('role', 'fan')->firstOrFail());
        $this->get(route('fixtures.index'))->assertOk()->assertSee(route('fixtures.show', $fixture))
            ->assertDontSeeText('Nuevo partido');
        $this->get(route('fixtures.show', $fixture))->assertOk()->assertSeeText('Gol visitante.')->assertDontSeeText('Consultar plantillas');
        $this->get(route('fixtures.squads', $fixture))->assertForbidden();
        $this->post(route('fixtures.store'), [])->assertForbidden();
        $this->put(route('fixtures.update', $fixture), ['home_score' => 12])->assertForbidden();
        $this->delete(route('fixtures.destroy', $fixture))->assertForbidden();
        $this->assertDatabaseCount('fixtures', 4);
        $this->assertSame(2, $fixture->fresh()->home_score);

        $this->actingAs(User::where('role', 'coach')->firstOrFail());
        $this->get(route('fixtures.squads', $fixture))->assertOk()->assertSeeText('Plantillas del encuentro')->assertSeeText('#1');
        $this->get(route('fixtures.edit', $fixture))->assertForbidden();

        $referee = User::withRole('referee')->firstOrFail();
        $this->actingAs($referee);
        $this->get(route('fixtures.create'))->assertForbidden();
        $this->get(route('fixtures.edit', $fixture))->assertForbidden();
        $this->delete(route('fixtures.destroy', $fixture))->assertForbidden();
        $this->actingAs(User::where('role', 'organizer')->firstOrFail());
        $this->get(route('fixtures.create'))->assertOk()->assertSee('type="date"', false);
        $this->get(route('fixtures.edit', $fixture))->assertOk()->assertSee('value="2026-09-12"', false);
        $data = [
            ...$fixture->only('season_id', 'home_team_id', 'away_team_id', 'status'),
            'matchday' => 20, 'date' => '2026-12-01', 'time' => '19:30',
            'home_score' => 0, 'away_score' => 0,
            'referee_id' => $referee->id,
        ];
        $this->post(route('fixtures.store'), [...$data, 'away_team_id' => $fixture->home_team_id, 'away_score' => null])
            ->assertSessionHasErrors(['away_team_id', 'away_score']);
        $this->post(route('fixtures.store'), [...$data, 'date' => '2028-12-01'])->assertSessionHasErrors('date');
        $this->post(route('fixtures.store'), [...$data, 'referee_id' => User::withRole('fan')->value('id')])
            ->assertSessionHasErrors('referee_id');
        $this->post(route('fixtures.store'), $data)->assertSessionHasNoErrors();
        $created = Fixture::where('matchday', 20)->firstOrFail();
        $this->assertSame($referee->id, $created->referee_id);
        $this->put(route('fixtures.update', $created), [...$data, 'home_score' => 2])->assertSessionHasNoErrors();
        $this->assertSame(2, $created->fresh()->home_score);
        $this->post(route('fixtures.store'), $data)->assertSessionHasErrors('matchday');
        $this->put(route('fixtures.update', $fixture), $data)->assertSessionHasErrors('date');

        Team::findOrFail($created->home_team_id)->delete();
        $this->get(route('fixtures.show', $created))->assertOk()->assertSeeText($created->homeTeam->name);
        $this->post(route('fixtures.store'), [...$data, 'matchday' => 21])->assertSessionHasErrors('home_team_id');
        $this->put(route('fixtures.update', $created), $data)->assertSessionHasNoErrors();

        $this->actingAs(User::where('role', 'organizer')->firstOrFail());
        $this->delete(route('fixtures.destroy', $created))->assertRedirect(route('fixtures.index'));
        $this->assertSoftDeleted($created);
    }

    public function test_checkbox_restores_checked_state_and_leaves_it_clear_when_omitted(): void
    {
        $this->from(route('login'))->post(route('login.store'), ['email' => 'bad', 'remember' => '1'])
            ->assertSessionHasErrors('email');
        $this->withCookie(config('session.cookie'), session()->getId());
        $checked = $this->get(route('login'))->assertOk();
        $this->assertMatchesRegularExpression('/<input[^>]*name="remember"[^>]*\bchecked\b/s', $checked->getContent());
        $this->from(route('login'))->post(route('login.store'), ['email' => 'bad'])->assertSessionHasErrors('email');
        $unchecked = $this->get(route('login'))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="remember"[^>]*\bchecked\b/s', $unchecked->getContent());
    }
}
