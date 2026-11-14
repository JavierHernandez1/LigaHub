<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveFixtureRequest;
use App\Models\Fixture;
use App\Models\PlayerTeam;
use App\Models\Season;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FixtureController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Fixture::class);

        return view('fixtures.index', [
            'fixtures' => Fixture::with(['homeTeam', 'awayTeam'])->orderByDesc('scheduled_at')->orderByDesc('id')->paginate(10),
        ]);
    }

    public function show(Fixture $fixture): View
    {
        Gate::authorize('view', $fixture);

        return view('fixtures.show', ['fixture' => $fixture->load(['homeTeam', 'awayTeam', 'events.team', 'events.player'])]);
    }

    public function squads(Fixture $fixture): View
    {
        Gate::authorize('viewSquads', $fixture);

        $teams = collect([$fixture->homeTeam, $fixture->awayTeam]);
        $squads = $teams->mapWithKeys(fn (Team $team) => [
            $team->id => PlayerTeam::forFixture($fixture, $team->id)->with('player')->orderBy('squad_number')->get(),
        ]);

        return view('fixtures.squads', compact('fixture', 'teams', 'squads'));
    }

    public function create(): View
    {
        Gate::authorize('create', Fixture::class);

        return $this->form(new Fixture);
    }

    public function store(SaveFixtureRequest $request): RedirectResponse
    {
        return redirect()->route('fixtures.show', Fixture::create($request->fixtureData()))
            ->with('success', 'Partido creado.');
    }

    public function edit(Fixture $fixture): View
    {
        Gate::authorize('update', $fixture);

        return $this->form($fixture);
    }

    public function update(SaveFixtureRequest $request, Fixture $fixture): RedirectResponse
    {
        $fixture->update($request->fixtureData());

        return redirect()->route('fixtures.show', $fixture)->with('success', 'Partido actualizado.');
    }

    public function destroy(Fixture $fixture): RedirectResponse
    {
        Gate::authorize('delete', $fixture);
        $fixture->delete();

        return redirect()->route('fixtures.index')->with('success', 'Partido retirado.');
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
        ]);
    }
}
