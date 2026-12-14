<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManagesRecords;
use App\Models\Competition;
use App\Services\CompetitionManagement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CompetitionManager extends Component
{
    use ManagesRecords, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $type = '';

    #[Url]
    public bool $active = false;

    protected function recordClass(): string
    {
        return Competition::class;
    }

    protected function defaults(): array
    {
        return ['name' => '', 'slug' => '', 'description' => '', 'type' => 'league', 'organizer' => ''];
    }

    protected function storeRecord(?Model $record): void
    {
        app(CompetitionManagement::class)->save(auth()->user(), $this->data, $record);
    }

    protected function removeRecord(Model $record): void
    {
        app(CompetitionManagement::class)->retire(auth()->user(), $record);
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'type', 'active'], true)) {
            $this->resetValidation($name);
            $this->resetPage();
        }
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Competition::class);
        $valid = $this->validFilters([
            'search' => ['string', 'max:100'], 'type' => ['nullable', Rule::in(array_keys(Competition::TYPES))],
            'active' => ['boolean'],
        ]);
        $records = Competition::query()->when(! $valid, fn ($query) => $query->whereRaw('1 = 0'))->where('name', 'like', '%'.$this->search.'%')
            ->when($this->type, fn ($query) => $query->ofType($this->type))
            ->when($this->active, fn ($query) => $query->activeOn(today()->toDateString()))
            ->orderBy('name')->orderBy('id')->paginate(10);

        return view('livewire.competition-manager', compact('records'));
    }
}
