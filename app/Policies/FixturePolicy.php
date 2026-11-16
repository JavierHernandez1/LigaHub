<?php

namespace App\Policies;

use App\Models\Fixture;
use App\Models\Team;
use App\Models\User;

class FixturePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Fixture $fixture): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['admin', 'organizer']);
    }

    public function viewSquads(User $user, Fixture $fixture): bool
    {
        return $user->hasRole(['admin', 'organizer'])
            || ($user->hasRole('referee') && $fixture->referee_id === $user->id)
            || ($user->hasRole('coach') && Team::managedBy($user)->whereKey([$fixture->home_team_id, $fixture->away_team_id])->exists());
    }

    public function update(User $user, Fixture $fixture): bool
    {
        return $user->hasRole(['admin', 'organizer']);
    }

    public function delete(User $user, Fixture $fixture): bool
    {
        return $user->hasRole(['admin', 'organizer']);
    }

    public function recordResult(User $user, Fixture $fixture): bool
    {
        return in_array($fixture->status, ['scheduled', 'completed'], true)
            && ($user->hasRole(['admin', 'organizer'])
                || ($user->hasRole('referee') && $fixture->referee_id === $user->id));
    }
}
