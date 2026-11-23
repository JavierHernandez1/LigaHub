<?php

namespace Tests\Feature;

use App\Livewire\FixtureCalendar;
use App\Models\Fixture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_clear_pagination_refresh_and_validation_are_functional(): void
    {
        $this->seed();
        $user = User::withRole('fan')->firstOrFail();
        Fixture::factory()->count(12)->create();
        $fixture = Fixture::whereNotNull('referee_id')->firstOrFail();
        $component = Livewire::actingAs($user)->test(FixtureCalendar::class)
            ->assertSee('Calendario de partidos')
            ->call('setPage', 2)->assertSet('paginators.page', 2)
            ->set('season', (string) $fixture->season_id)->assertSet('paginators.page', 1)
            ->set('status', 'completed')->assertSee(route('fixtures.show', $fixture))
            ->set('team', (string) $fixture->home_team_id)
            ->assertSee(route('fixtures.show', $fixture))
            ->set('from', '2026-09-12')->set('until', '2026-09-12')
            ->call('applyFilters')->assertSee(route('fixtures.show', $fixture))
            ->set('until', '2025-01-01')->assertHasErrors('until')
            ->assertDontSee(route('fixtures.show', $fixture))
            ->call('clearFilters')->assertSet('season', '')->assertSet('team', '')
            ->assertSet('from', '')->assertSet('until', '')->assertSet('status', '');

        $component->set('season', (string) $fixture->season_id)->set('status', 'postponed')
            ->assertDontSee(route('fixtures.show', $fixture));
        $fixture->update(['status' => 'postponed']);
        $component->call('$refresh')->assertSee(route('fixtures.show', $fixture));
    }

    public function test_referee_filter_and_tampered_component_requests_respect_permissions(): void
    {
        $this->seed();
        $fixture = Fixture::whereNotNull('referee_id')->firstOrFail();
        $other = Fixture::whereNull('referee_id')->firstOrFail();
        $this->actingAs($fixture->referee)->get(route('fixtures.index', ['mine' => 'true']))
            ->assertOk()->assertSee(route('fixtures.show', $fixture))
            ->assertDontSee(route('fixtures.show', $other));
        Livewire::actingAs($fixture->referee)->test(FixtureCalendar::class)
            ->set('mine', true)->assertSee(route('fixtures.show', $fixture))
            ->assertDontSee(route('fixtures.show', $other));
        Livewire::actingAs(User::withRole('fan')->firstOrFail())->test(FixtureCalendar::class)
            ->set('mine', true)->assertHasErrors('mine')
            ->set('season', '9999999')->assertHasErrors('season');
        auth()->logout();
        Livewire::test(FixtureCalendar::class)->assertForbidden();
        $this->get(route('fixtures.index'))->assertRedirect(route('login'));
    }
}
