<?php

namespace App\Livewire;

use App\Http\Requests\SaveTeamRequest;
use App\Livewire\Concerns\ManagesRecords;
use App\Models\Team;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TeamManager extends Component
{
    use ManagesRecords, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $city = '';

    protected function recordClass(): string
    {
        return Team::class;
    }

    protected function defaults(): array
    {
        return ['name' => '', 'slug' => '', 'city' => '', 'venue_id' => '', 'founded_year' => ''];
    }

    protected function storeRecord(?Model $record): void
    {
        $valid = Validator::make(SaveTeamRequest::normalize($this->data), SaveTeamRequest::rulesFor($record), (new SaveTeamRequest)->messages())->validate();
        $record ??= new Team;
        $record->fill($valid)->save();
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'city'], true)) {
            $this->resetValidation($name);
            $this->resetPage();
        }
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Team::class);
        $valid = $this->validFilters(['search' => ['string', 'max:100'], 'city' => ['string', 'max:255']]);
        $records = Team::with('venue')->when(! $valid, fn ($query) => $query->whereRaw('1 = 0'))->when(auth()->user()->hasRole('coach'), fn ($query) => $query->managedBy(auth()->user()))
            ->where('name', 'like', '%'.$this->search.'%')->when($this->city !== '', fn ($query) => $query->where('city', $this->city))
            ->orderBy('name')->orderBy('id')->paginate(10);
        $venues = Venue::withTrashed()->where(function ($query): void {
            $query->whereNull('deleted_at')->when($this->recordId, fn ($venues) => $venues->orWhere('id', $this->data['venue_id'] ?? null));
        })->orderBy('name')->pluck('name', 'id')->all();

        return view('livewire.team-manager', compact('records', 'venues'));
    }
}
