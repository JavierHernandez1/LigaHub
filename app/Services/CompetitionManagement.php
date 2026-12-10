<?php

namespace App\Services;

use App\Http\Requests\StoreCompetitionRequest;
use App\Models\Competition;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class CompetitionManagement
{
    public function save(User $user, array $data, ?Competition $competition = null): Competition
    {
        Gate::forUser($user)->authorize($competition ? 'update' : 'create', $competition ?? Competition::class);
        $valid = Validator::make(StoreCompetitionRequest::normalize($data), StoreCompetitionRequest::rulesFor($competition),
            (new StoreCompetitionRequest)->messages())->validate();
        $competition ??= new Competition;
        $competition->fill($valid)->save();

        return $competition;
    }

    public function retire(User $user, Competition $competition): void
    {
        Gate::forUser($user)->authorize('delete', $competition);
        $competition->delete();
    }
}
