<?php

namespace App\Policies;

use App\Models\Player;
use App\Models\User;

class PlayerPolicy
{
    public function view(User $user, Player $player): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('player') && $player->user_id === $user->id);
    }

    public function assignAccount(User $user, Player $player): bool
    {
        return $user->hasRole('admin') && ! $player->trashed();
    }
}
