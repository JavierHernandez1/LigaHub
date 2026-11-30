<?php

namespace App\Services;

use App\Models\Season;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SeasonFinalization
{
    public function complete(Season $season): bool
    {
        return DB::transaction(function () use ($season): bool {
            $current = Season::whereHas('competition')->lockForUpdate()->findOrFail($season->id);
            if ($current->status === 'completed') {
                return false;
            }
            if ($current->status !== 'active' || $current->ends_on->greaterThanOrEqualTo(today())) {
                throw ValidationException::withMessages(['season' => 'Solo se puede finalizar una temporada activa cuya fecha de fin ya ha pasado.']);
            }
            if (! $current->fixtures()->exists() || $current->fixtures()->where(function (Builder $matches): void {
                $matches->whereNotIn('status', ['completed', 'cancelled'])
                    ->orWhere(fn (Builder $completed) => $completed->where('status', 'completed')
                        ->where(fn (Builder $scores) => $scores->whereNull('home_score')->orWhereNull('away_score')));
            })->exists()) {
                throw ValidationException::withMessages(['season' => 'La temporada necesita partidos y no puede tener pendientes ni marcadores incompletos.']);
            }
            $current->update(['status' => 'completed']);

            return true;
        });
    }
}
