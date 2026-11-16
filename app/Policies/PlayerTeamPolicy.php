<?php

namespace App\Policies;

use App\Models\PlayerTeam;
use App\Models\Team;
use App\Models\User;

class PlayerTeamPolicy
{
    public function create(User $user, Team $team): bool
    {
        return ! $team->trashed() && ($user->hasRole('admin')
            || ($user->hasRole('coach') && $user->can('view', $team)));
    }

    public function update(User $user, PlayerTeam $membership): bool
    {
        return $membership->team !== null && $this->create($user, $membership->team);
    }
}
