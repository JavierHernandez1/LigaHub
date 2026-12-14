<?php

namespace App\Http\Controllers;

use App\Http\Requests\FixtureFiltersRequest;
use App\Http\Requests\RecordResultRequest;
use App\Http\Requests\SaveFixtureRequest;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use App\Services\FixtureQueries;
use App\Services\FixtureScheduling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FixtureController extends Controller
{
    public function index(FixtureFiltersRequest $request): View
    {
        Gate::authorize('viewAny', Fixture::class);

        return view('fixtures.index', ['filters' => $request->validated()]);
    }

    public function show(Fixture $fixture): View
    {
        Gate::authorize('view', $fixture);

        return view('fixtures.show', ['fixture' => $fixture->load(['homeTeam', 'awayTeam', 'venue', 'referee', 'events.team', 'events.player'])]);
    }

    public function squads(Request $request, Fixture $fixture, FixtureQueries $queries): View
    {
        Gate::authorize('viewSquads', $fixture);

        return view('fixtures.squads', ['fixture' => $fixture, ...$queries->squads($fixture, $request->user())]);
    }

    public function create(): View
    {
        Gate::authorize('create', Fixture::class);

        return $this->form(new Fixture);
    }

    public function store(SaveFixtureRequest $request, FixtureScheduling $scheduling): RedirectResponse
    {
        return redirect()->route('fixtures.show', $scheduling->save($request->fixtureData()))
            ->with('success', __('Partido creado.'));
    }

    public function edit(Fixture $fixture): View
    {
        Gate::authorize('update', $fixture);

        return $this->form($fixture);
    }

    public function update(SaveFixtureRequest $request, Fixture $fixture, FixtureScheduling $scheduling): RedirectResponse
    {
        $scheduling->save($request->fixtureData(), $fixture);

        return redirect()->route('fixtures.show', $fixture)->with('success', __('Partido actualizado.'));
    }

    public function destroy(Fixture $fixture): RedirectResponse
    {
        Gate::authorize('delete', $fixture);
        $fixture->delete();

        return redirect()->route('fixtures.index')->with('success', __('Partido retirado.'));
    }

    public function recordResult(RecordResultRequest $request, Fixture $fixture, FixtureScheduling $scheduling): RedirectResponse
    {
        $scheduling->recordResult($request->user(), $fixture, $request->validated());

        return redirect()->route('fixtures.show', $fixture)->with('success', __('Resultado registrado.'));
    }

    private function form(Fixture $fixture): View
    {
        $teamOptions = fn (?int $currentId) => Team::withTrashed()
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $currentId))
            ->orderBy('name')->pluck('name', 'id')->all();

        return view('fixtures.form', [
            'fixture' => $fixture,
            'homeTeams' => $teamOptions($fixture->home_team_id),
            'awayTeams' => $teamOptions($fixture->away_team_id),
            'seasons' => Season::orderByDesc('starts_on')->pluck('name', 'id')->all(),
            'referees' => User::withRole('referee')->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
