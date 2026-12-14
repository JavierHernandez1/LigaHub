<?php

namespace App\Services;

use App\Events\SquadMembershipChanged;
use App\Models\Player;
use App\Models\PlayerTeam;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SquadManagement
{
    public function enroll(User $user, Team $team, array $data): PlayerTeam
    {
        return $this->write(function () use ($user, $team, $data): PlayerTeam {
            Gate::forUser($user)->authorize('create', [PlayerTeam::class, Team::findOrFail($team->id)]);
            $season = Season::findOrFail($data['season_id']);
            if ($data['joined_on'] < $season->starts_on->toDateString()
                || $data['joined_on'] > $season->ends_on->toDateString()) {
                throw ValidationException::withMessages(['joined_on' => __('El alta debe quedar dentro de la temporada.')]);
            }

            $player = Player::create(Arr::only($data, ['first_name', 'last_name']));

            $membership = $team->squadMemberships()->create([
                ...Arr::except($data, ['first_name', 'last_name']),
                'player_id' => $player->id,
            ]);
            SquadMembershipChanged::dispatch($membership->id);

            return $membership;
        });
    }

    public function update(User $user, PlayerTeam $membership, array $data): void
    {
        $this->write(function () use ($user, $membership, $data): void {
            $current = PlayerTeam::with(['team', 'season'])->findOrFail($membership->id);
            Gate::forUser($user)->authorize('update', $current);

            $leftOn = $data['left_on'];
            if ($leftOn !== null) {
                if ($leftOn < $current->joined_on->toDateString() || $leftOn > $current->season->ends_on->toDateString()) {
                    throw ValidationException::withMessages(['left_on' => __('La baja debe quedar entre el alta y el final de la temporada.')]);
                }

                $affectsActa = $current->player->events()->where('team_id', $current->team_id)
                    ->whereHas('fixture', fn ($fixtures) => $fixtures->withTrashed()
                        ->where('season_id', $current->season_id)->whereDate('scheduled_at', '>', $leftOn))
                    ->exists();
                if ($affectsActa) {
                    throw ValidationException::withMessages(['left_on' => __('Hay eventos del jugador posteriores a esa baja.')]);
                }
            }

            $current->fill($data);
            if ($current->isDirty()) {
                $current->save();
                SquadMembershipChanged::dispatch($current->id);
            }
        });
    }

    private function write(Closure $operation): mixed
    {
        try {
            return DB::transaction($operation);
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), 'player_team.team_id, player_team.season_id, player_team.squad_number')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['squad_number' => __('El dorsal ya está reservado en ese equipo y temporada.')]);
        }
    }
}
