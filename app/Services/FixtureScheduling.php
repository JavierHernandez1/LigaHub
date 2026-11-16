<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Season;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FixtureScheduling
{
    public function save(array $data, ?Fixture $fixture = null): Fixture
    {
        try {
            return DB::transaction(function () use ($data, $fixture): Fixture {
                $season = Season::find($data['season_id']);
                if ($season === null) {
                    throw ValidationException::withMessages(['season_id' => 'Selecciona una temporada disponible.']);
                }

                $date = substr($data['scheduled_at'], 0, 10);
                if ($date < $season->starts_on->toDateString() || $date > $season->ends_on->toDateString()) {
                    throw ValidationException::withMessages(['date' => 'La fecha debe quedar dentro de la temporada.']);
                }

                $fixture = $fixture ? Fixture::findOrFail($fixture->id) : new Fixture;
                $fixture->fill($data);

                if ($fixture->exists && $fixture->events()->exists() && (
                    $fixture->isDirty(['season_id', 'home_team_id', 'away_team_id'])
                    || $fixture->getOriginal('scheduled_at')->toDateString() !== $date
                )) {
                    throw ValidationException::withMessages(['date' => 'El acta existente fija la fecha, los equipos y la temporada.']);
                }

                $fixture->save();

                return $fixture;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // SQLite reports the columns involved in this uniqueness constraint.
            if (! str_contains($exception->getMessage(), 'fixtures.season_id, fixtures.matchday, fixtures.home_team_id, fixtures.away_team_id')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['matchday' => 'Ya existe ese cruce en la jornada y temporada.']);
        }
    }
}
