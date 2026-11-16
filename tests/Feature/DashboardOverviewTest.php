<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_does_not_expose_the_private_calendar(): void
    {
        $fixture = Fixture::factory()->create();

        $this->get(route('home'))->assertOk()
            ->assertSee('images/football/match-night.webp')
            ->assertSee(route('fixtures.index'))
            ->assertDontSee(route('fixtures.show', $fixture));

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('fixtures.index'))->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_future_fixtures_and_recent_results_from_the_database(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 16)->startOfDay());
        $upcoming = Fixture::factory()->create(['scheduled_at' => now()->addDay()]);
        $result = Fixture::factory()->completed()->create(['scheduled_at' => now()->subDay()]);
        $past = Fixture::factory()->create(['scheduled_at' => now()->subDay()]);
        $cancelled = Fixture::factory()->create(['status' => 'cancelled', 'scheduled_at' => now()->addDay()]);
        $retired = Fixture::factory()->create(['scheduled_at' => now()->addDay()]);
        $retired->delete();

        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
            ->assertSeeInOrder([
                'Próximos partidos', route('fixtures.show', $upcoming),
                'Últimos resultados', route('fixtures.show', $result),
            ])
            ->assertDontSee(route('fixtures.show', $past))
            ->assertDontSee(route('fixtures.show', $cancelled))
            ->assertDontSee(route('fixtures.show', $retired));
    }
}
