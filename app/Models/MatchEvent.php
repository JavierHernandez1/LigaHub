<?php

namespace App\Models;

use Database\Factories\MatchEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class MatchEvent extends Model
{
    /** @use HasFactory<MatchEventFactory> */
    use HasFactory;

    public const TYPES = ['goal', 'assist', 'yellow_card', 'red_card', 'substitution'];

    protected $fillable = [
        'fixture_id',
        'team_id',
        'player_id',
        'type',
        'minute',
        'extra_minute',
        'notes',
    ];

    protected static function booted(): void
    {
        static::saving(function (MatchEvent $event): void {
            $fixture = $event->fixture()->first();
            if (! $fixture || ! in_array((int) $event->team_id, [(int) $fixture->home_team_id, (int) $fixture->away_team_id], true)) {
                throw ValidationException::withMessages(['team_id' => 'El equipo debe participar en el partido.']);
            }

            if (! in_array($event->type, self::TYPES, true)) {
                throw ValidationException::withMessages(['type' => 'El tipo de evento no es válido.']);
            }

            if ($event->player_id === null) {
                if (in_array($event->type, ['assist', 'substitution'], true) || blank($event->notes)) {
                    throw ValidationException::withMessages(['player_id' => 'Indica el jugador o, para goles y tarjetas, anota a quién corresponde el evento.']);
                }

                return;
            }

            if (! PlayerTeam::forFixture($fixture, (int) $event->team_id)->where('player_id', $event->player_id)->exists()) {
                throw ValidationException::withMessages(['player_id' => 'El jugador debe estar inscrito en ese equipo y temporada en la fecha del partido.']);
            }
        });
    }

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class)->withTrashed();
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class)->withTrashed();
    }
}
