<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'organizer', 'coach']);
    }

    public function view(User $user, Team $team): bool
    {
        return $user->hasRole(['admin', 'organizer'])
            || ($user->hasRole('coach') && Team::managedBy($user)->whereKey($team->id)->exists());
    }

    public function assignCoach(User $user, Team $team): bool
    {
        return $user->hasRole('admin') && ! $team->trashed();
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Team $team): bool
    {
        return $this->create($user) && ! $team->trashed();
    }

    public function delete(User $user, Team $team): bool
    {
        return $this->update($user, $team);
    }
}
