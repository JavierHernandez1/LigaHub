<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveSquadMembershipRequest;
use App\Models\PlayerTeam;
use App\Models\Season;
use App\Models\Team;
use App\Services\SquadManagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SquadMembershipController extends Controller
{
    public function create(Team $team): View
    {
        Gate::authorize('create', [PlayerTeam::class, $team]);

        return view('teams.membership', [
            'team' => $team,
            'membership' => null,
            'seasons' => Season::with('competition')->orderByDesc('starts_on')->get()
                ->mapWithKeys(fn (Season $season) => [$season->id => $season->name.' - '.($season->competition?->name ?? 'Competición retirada')])->all(),
        ]);
    }

    public function store(SaveSquadMembershipRequest $request, Team $team, SquadManagement $squads): RedirectResponse
    {
        $squads->enroll($request->user(), $team, $request->membershipData());

        return redirect()->route('teams.show', $team)->with('success', __('Jugador inscrito.'));
    }

    public function edit(Team $team, PlayerTeam $squadMembership): View
    {
        Gate::authorize('update', $squadMembership);

        return view('teams.membership', ['team' => $team, 'membership' => $squadMembership]);
    }

    public function update(SaveSquadMembershipRequest $request, Team $team, PlayerTeam $squadMembership, SquadManagement $squads): RedirectResponse
    {
        $squads->update($request->user(), $squadMembership, $request->membershipData());

        return redirect()->route('teams.show', $team)->with('success', __('Afiliación actualizada.'));
    }
}
