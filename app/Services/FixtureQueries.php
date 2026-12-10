<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\PlayerTeam;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class FixtureQueries
{
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        return $this->filtered($filters, $user)->orderByDesc('scheduled_at')->orderByDesc('id')
            ->paginate(10)->appends($filters);
    }

    public function filtered(array $filters, User $user): Builder
    {
        return Fixture::with(['homeTeam', 'awayTeam', 'venue'])
            ->when($filters['mine'] ?? false, fn (Builder $query) => $query->assignedTo($user))
            ->when($filters['season'] ?? null, fn (Builder $query, $id) => $query->where('season_id', $id))
            ->when($filters['team'] ?? null, fn (Builder $query, $id) => $query->involvingTeam((int) $id))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->withStatus($status))
            ->when($filters['matchday'] ?? null, fn (Builder $query, $day) => $query->where('matchday', $day))
            ->scheduledBetween($filters['from'] ?? null, $filters['until'] ?? null);
    }

    public function squads(Fixture $fixture, User $user): array
    {
        $fixture->loadMissing(['homeTeam', 'awayTeam']);
        $teams = collect([$fixture->homeTeam, $fixture->awayTeam]);
        if ($user->hasRole('coach')) {
            $managed = Team::managedBy($user)->whereKey($teams->pluck('id')->all())->pluck('id');
            $teams = $teams->whereIn('id', $managed);
        }
        $squads = $teams->mapWithKeys(fn (Team $team) => [
            $team->id => PlayerTeam::forFixture($fixture, $team->id)->with('player')->orderBy('squad_number')->get(),
        ]);

        return compact('teams', 'squads');
    }
}
