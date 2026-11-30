<?php

namespace App\Livewire;

use App\Http\Requests\FixtureFiltersRequest;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\Team;
use App\Services\FixtureQueries;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class FixtureCalendar extends Component
{
    use WithPagination;

    #[Url]
    public string $season = '';

    #[Url]
    public string $team = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $until = '';

    #[Url]
    public bool $mine = false;

    public function mount(array $initialFilters = []): void
    {
        foreach (['season', 'team', 'status', 'from', 'until'] as $name) {
            $value = old($name, $initialFilters[$name] ?? '');
            $this->{$name} = is_scalar($value) ? (string) $value : '';
        }
        $this->mine = (bool) old('mine', $initialFilters['mine'] ?? false);
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['season', 'team', 'status', 'from', 'until', 'mine'], true)) {
            $this->resetPage();
        }
    }

    public function applyFilters(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('season', 'team', 'status', 'from', 'until', 'mine');
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Fixture::class);
        $user = auth()->user();
        $data = array_filter($this->only(['season', 'team', 'status', 'from', 'until', 'mine']),
            fn ($value) => $value !== '' && $value !== false);
        $validator = Validator::make($data, FixtureFiltersRequest::rulesFor($user, $this->from !== ''), FixtureFiltersRequest::filterMessages());
        $this->setErrorBag($validator->errors());
        $fixtures = $validator->fails()
            ? new LengthAwarePaginator([], 0, 10, 1, ['path' => route('fixtures.index')])
            : app(FixtureQueries::class)->paginate($validator->validated(), $user);

        return view('livewire.fixture-calendar', [
            'fixtures' => $fixtures,
            'teams' => Team::withTrashed()->orderBy('name')->pluck('name', 'id')->all(),
            'seasons' => Season::with('competition:id,name')->orderByDesc('starts_on')->orderByDesc('id')->get()
                ->mapWithKeys(fn (Season $season) => [
                    $season->id => ($season->competition?->name ?? 'Competición retirada').' · '.$season->name,
                ])->all(),
        ]);
    }
}
