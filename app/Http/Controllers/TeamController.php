<?php

namespace App\Http\Controllers;

use App\Models\PlayerTeam;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Team::class);
        $user = $request->user();

        return view('teams.index', [
            'teams' => Team::query()->when($user->hasRole('coach'), fn ($query) => $query->managedBy($user))
                ->orderBy('name')->orderBy('id')->paginate(10),
        ]);
    }

    public function show(Team $team): View
    {
        Gate::authorize('view', $team);
        $canAssignCoach = Gate::allows('assignCoach', $team);

        return view('teams.show', [
            'team' => $team,
            'memberships' => $team->squadMemberships()->with(['player', 'season'])->orderByDesc('season_id')->orderBy('squad_number')->paginate(20),
            'canManageSquad' => Gate::allows('create', [PlayerTeam::class, $team]),
            'coaches' => $canAssignCoach ? $team->coaches()->orderBy('name')->get() : collect(),
            'coachOptions' => $canAssignCoach ? User::withRole('coach')->orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }

    public function assignCoach(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('assignCoach', $team);
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'coach')],
        ]);
        $team->coaches()->syncWithoutDetaching([$data['user_id']]);

        return back()->with('success', __('Responsable asignado.'));
    }

    public function removeCoach(Team $team, User $coach): RedirectResponse
    {
        Gate::authorize('assignCoach', $team);
        $team->coaches()->detach($coach->id);

        return back()->with('success', __('Asignación retirada.'));
    }
}
