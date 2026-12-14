<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompetitionRequest;
use App\Http\Requests\UpdateCompetitionRequest;
use App\Models\Competition;
use App\Services\CompetitionManagement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Competition::class);

        $filters = $request->validate([
            'type' => ['nullable', 'string', Rule::in(array_keys(Competition::TYPES))],
            'active' => ['sometimes', 'boolean'],
        ]);
        $competitions = Competition::query()
            ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->ofType($type))
            ->when($request->boolean('active'), fn (Builder $query) => $query->activeOn(today()->toDateString()))
            ->latest()->orderByDesc('id')
            ->paginate(10)->appends($filters);

        return view('competitions.index', compact('competitions', 'filters'));
    }

    public function create(): View
    {
        Gate::authorize('create', Competition::class);

        return view('competitions.create');
    }

    public function store(StoreCompetitionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Competition::class);

        $competition = app(CompetitionManagement::class)->save($request->user(), $request->validated());

        return redirect()
            ->route('competitions.show', $competition)
            ->with('success', __('Competición creada correctamente.'));
    }

    public function show(Competition $competition): View
    {
        Gate::authorize('view', $competition);

        $seasons = $competition->seasons()->with('category')->orderByDesc('starts_on')->orderByDesc('id')->get();

        return view('competitions.show', compact('competition', 'seasons'));
    }

    public function edit(Competition $competition): View
    {
        Gate::authorize('update', $competition);

        return view('competitions.edit', compact('competition'));
    }

    public function update(
        UpdateCompetitionRequest $request,
        Competition $competition
    ): RedirectResponse {
        Gate::authorize('update', $competition);

        app(CompetitionManagement::class)->save($request->user(), $request->validated(), $competition);

        return redirect()
            ->route('competitions.show', $competition)
            ->with('success', __('Competición actualizada correctamente.'));
    }

    public function destroy(Competition $competition): RedirectResponse
    {
        Gate::authorize('delete', $competition);

        app(CompetitionManagement::class)->retire(request()->user(), $competition);

        return redirect()
            ->route('competitions.index')
            ->with('success', __('Competición eliminada correctamente.'));
    }
}
