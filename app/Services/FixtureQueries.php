<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\PlayerTeam;
use App\Models\Team;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class FixtureQueries
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Fixture::with(['homeTeam', 'awayTeam'])
            ->when($filters['team'] ?? null, fn (Builder $query, $id) => $query->involvingTeam((int) $id))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->withStatus($status))
            ->scheduledBetween($filters['from'] ?? null, $filters['until'] ?? null)
            ->orderByDesc('scheduled_at')->orderByDesc('id')
            ->paginate(10)->appends($filters);
    }

    public function squads(Fixture $fixture): array
    {
        $fixture->loadMissing(['homeTeam', 'awayTeam']);
        $teams = collect([$fixture->homeTeam, $fixture->awayTeam]);
        $squads = $teams->mapWithKeys(fn (Team $team) => [
            $team->id => PlayerTeam::forFixture($fixture, $team->id)->with('player')->orderBy('squad_number')->get(),
        ]);

        return compact('teams', 'squads');
    }
}
