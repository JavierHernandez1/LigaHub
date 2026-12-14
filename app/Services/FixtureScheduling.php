<?php

namespace App\Services;

use App\Events\FixtureChanged;
use App\Events\FixtureScheduled;
use App\Events\ResultRecorded;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FixtureScheduling
{
    public function save(array $data, ?Fixture $fixture = null): Fixture
    {
        try {
            return DB::transaction(function () use ($data, $fixture): Fixture {
                $season = Season::find($data['season_id']);
                if ($season === null) {
                    throw ValidationException::withMessages(['season_id' => __('Selecciona una temporada disponible.')]);
                }

                $date = substr($data['scheduled_at'], 0, 10);
                if ($date < $season->starts_on->toDateString() || $date > $season->ends_on->toDateString()) {
                    throw ValidationException::withMessages(['date' => __('La fecha debe quedar dentro de la temporada.')]);
                }

                if (isset($data['referee_id']) && ! User::withRole('referee')->whereKey($data['referee_id'])->exists()) {
                    throw ValidationException::withMessages(['referee_id' => __('Selecciona una cuenta de árbitro.')]);
                }

                $fixture = $fixture ? Fixture::findOrFail($fixture->id) : new Fixture;
                $fixture->fill($data);

                if ($fixture->exists && $fixture->events()->exists() && (
                    $fixture->isDirty(['season_id', 'home_team_id', 'away_team_id'])
                    || $fixture->getOriginal('scheduled_at')->toDateString() !== $date
                )) {
                    throw ValidationException::withMessages(['date' => __('El acta existente fija la fecha, los equipos y la temporada.')]);
                }

                $fixture->save();
                if ($fixture->wasRecentlyCreated) {
                    FixtureScheduled::dispatch($fixture->id);
                } elseif ($fixture->wasChanged()) {
                    FixtureChanged::dispatch($fixture->id);
                }

                return $fixture;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // SQLite reports the columns involved in this uniqueness constraint.
            if (! str_contains($exception->getMessage(), 'fixtures.season_id, fixtures.matchday, fixtures.home_team_id, fixtures.away_team_id')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['matchday' => __('Ya existe ese cruce en la jornada y temporada.')]);
        }
    }

    public function recordResult(User $user, Fixture $fixture, array $score): void
    {
        DB::transaction(function () use ($user, $fixture, $score): void {
            $current = Fixture::findOrFail($fixture->id);
            Gate::forUser($user)->authorize('recordResult', $current);
            $current->fill([
                'home_score' => $score['home_score'],
                'away_score' => $score['away_score'],
                'status' => 'completed',
            ]);
            if ($current->isDirty()) {
                $current->save();
                ResultRecorded::dispatch($current->id);
            }
        });
    }
}
