<?php

namespace App\Policies;

use App\Models\Player;
use App\Models\User;

class PlayerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Player $player): bool
    {
        return $this->create($user) && ! $player->trashed();
    }

    public function delete(User $user, Player $player): bool
    {
        return $this->update($user, $player);
    }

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
