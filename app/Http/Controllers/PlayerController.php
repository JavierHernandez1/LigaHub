<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlayerController extends Controller
{
    public function show(Player $player): View
    {
        Gate::authorize('view', $player);

        return view('players.show', [
            'player' => $player->load(['squadMemberships.team', 'squadMemberships.season']),
            'accountOptions' => Gate::allows('assignAccount', $player)
                ? User::withRole('player')
                    ->where(fn ($users) => $users->whereDoesntHave('player')->orWhere('id', $player->user_id))
                    ->orderBy('name')->pluck('name', 'id')->all()
                : [],
        ]);
    }

    public function assignAccount(Request $request, Player $player): RedirectResponse
    {
        Gate::authorize('assignAccount', $player);
        $data = $request->validate([
            'user_id' => ['present', 'nullable', 'integer', Rule::exists('users', 'id')->where('role', 'player'),
                Rule::unique('players', 'user_id')->ignore($player)],
        ]);

        try {
            $player->account()->associate($data['user_id'])->save();
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), 'players.user_id')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['user_id' => __('La cuenta ya está vinculada a otra ficha.')]);
        }

        return back()->with('success', __('Cuenta actualizada.'));
    }
}
