<?php

use App\Livewire\FixtureCalendar;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\User;
use Livewire\Livewire;

function sprintThreeCalendarFixtures(): array
{
    $season = Season::factory()->create(['starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
    $fixtures = [];
    foreach (['before' => '2026-11-15 23:59:59', 'first' => '2026-11-16 00:00:00',
        'last' => '2026-11-16 23:59:59', 'after' => '2026-11-17 00:00:00'] as $name => $date) {
        $fixtures[$name] = Fixture::factory()->for($season)->create(['scheduled_at' => $date]);
    }

    return $fixtures;
}

describe('Sprint 3 - real calendar date form', function () {
    it('renders the reusable date fields and shows all fixtures when dates are omitted', function () {
        $fixtures = sprintThreeCalendarFixtures();
        $response = $this->actingAs(User::factory()->create(['role' => 'fan']))
            ->get(route('fixtures.index'))->assertOk()
            ->assertSee('name="from"', false)->assertSee('name="until"', false)
            ->assertSee('type="date"', false);
        foreach ($fixtures as $fixture) {
            $response->assertSee(route('fixtures.show', $fixture));
        }
    });

    it('submits a valid interval and includes both ends of the requested day', function () {
        $fixtures = sprintThreeCalendarFixtures();
        $this->actingAs(User::factory()->create(['role' => 'fan']))
            ->get(route('fixtures.index', ['from' => '2026-11-16', 'until' => '2026-11-16']))
            ->assertOk()->assertSee('value="2026-11-16"', false)
            ->assertSee(route('fixtures.show', $fixtures['first']))
            ->assertSee(route('fixtures.show', $fixtures['last']))
            ->assertDontSee(route('fixtures.show', $fixtures['before']))
            ->assertDontSee(route('fixtures.show', $fixtures['after']));
    });

    it('supports either optional date and changes the records returned', function (string $field, string $included, string $excluded) {
        $fixtures = sprintThreeCalendarFixtures();
        $this->actingAs(User::factory()->create())
            ->get(route('fixtures.index', [$field => '2026-11-16']))
            ->assertOk()->assertSee(route('fixtures.show', $fixtures[$included]))
            ->assertDontSee(route('fixtures.show', $fixtures[$excluded]));
    })->with([['from', 'after', 'before'], ['until', 'before', 'after']]);

    it('rejects invalid dates and reversed ranges on the HTTP endpoint', function (array $filters, string $field) {
        $this->actingAs(User::factory()->create())
            ->getJson(route('fixtures.index', $filters))->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    })->with([
        [['from' => 'not-a-date'], 'from'],
        [['until' => '2026-02-30'], 'until'],
        [['from' => '2026/11/16'], 'from'],
        [['from' => '2026-11-17', 'until' => '2026-11-16'], 'until'],
    ]);

    it('keeps form values and displays a server error after an invalid browser GET', function () {
        $this->actingAs(User::factory()->create())
            ->from(route('fixtures.index'))
            ->get(route('fixtures.index', ['from' => '2026-11-17', 'until' => '2026-11-16']))
            ->assertRedirect(route('fixtures.index'))->assertSessionHasErrors('until');
        $this->get(route('fixtures.index'))->assertOk()
            ->assertSee('value="2026-11-17"', false)->assertSee('value="2026-11-16"', false)
            ->assertSee('aria-invalid="true"', false)->assertSee('id="until-error"', false)
            ->assertSeeText('La fecha Hasta no puede ser anterior a Desde.');
    });

    it('validates Livewire changes with the same rules without returning invalid results', function () {
        $fixtures = sprintThreeCalendarFixtures();
        Livewire::actingAs(User::factory()->create())->test(FixtureCalendar::class)
            ->set('from', '2026-11-16')->set('until', '2026-11-16')
            ->assertSee(route('fixtures.show', $fixtures['first']))
            ->assertDontSee(route('fixtures.show', $fixtures['after']))
            ->set('until', '2026-11-15')->assertHasErrors('until')
            ->assertSee('aria-invalid="true"', false)
            ->assertDontSee(route('fixtures.show', $fixtures['first']));
    });

    it('requires login and never allows a fan to use the referee-only filter', function () {
        $this->get(route('fixtures.index', ['from' => '2026-11-16']))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'fan']))
            ->getJson(route('fixtures.index', ['from' => '2026-11-16', 'mine' => 1]))
            ->assertUnprocessable()->assertJsonValidationErrors('mine');
    });
})->group('sprint3');
