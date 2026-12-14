<?php

namespace App\Livewire;

use App\Http\Requests\SavePlayerRequest;
use App\Livewire\Concerns\ManagesRecords;
use App\Models\Player;
use App\Models\Season;
use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PlayerManager extends Component
{
    use ManagesRecords, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $team = '';

    #[Url]
    public string $season = '';

    protected function recordClass(): string
    {
        return Player::class;
    }

    protected function defaults(): array
    {
        return ['first_name' => '', 'last_name' => '', 'document_number' => '', 'birth_date' => '', 'preferred_foot' => 'right'];
    }

    protected function storeRecord(?Model $record): void
    {
        $valid = Validator::make(SavePlayerRequest::normalize($this->data), SavePlayerRequest::rulesFor($record), (new SavePlayerRequest)->messages())->validate();
        $record ??= new Player;
        $record->fill($valid)->save();
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'team', 'season'], true)) {
            $this->resetValidation($name);
            $this->resetPage();
        }
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Player::class);
        $valid = $this->validFilters([
            'search' => ['string', 'max:100'], 'team' => ['nullable', 'integer', 'exists:teams,id'],
            'season' => ['nullable', 'integer', 'exists:seasons,id'],
        ]);
        $records = Player::query()->when(! $valid, fn ($query) => $query->whereRaw('1 = 0'))->where(fn ($query) => $query->where('first_name', 'like', '%'.$this->search.'%')->orWhere('last_name', 'like', '%'.$this->search.'%'))
            ->when($this->team !== '' || $this->season !== '', fn ($query) => $query->whereHas('squadMemberships', fn ($members) => $members
                ->when($this->team !== '', fn ($members) => $members->where('team_id', $this->team))
                ->when($this->season !== '', fn ($members) => $members->where('season_id', $this->season))))
            ->orderBy('last_name')->orderBy('id')->paginate(10);

        return view('livewire.player-manager', [
            'records' => $records, 'teams' => Team::withTrashed()->orderBy('name')->pluck('name', 'id')->all(),
            'seasons' => Season::orderByDesc('starts_on')->pluck('name', 'id')->all(),
        ]);
    }
}
