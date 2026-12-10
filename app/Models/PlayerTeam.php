<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class PlayerTeam extends Pivot
{
    protected $table = 'player_team';

    public $incrementing = true;

    public const POSITIONS = [
        'goalkeeper' => 'Portería',
        'defender' => 'Defensa',
        'midfielder' => 'Centrocampo',
        'forward' => 'Delantera',
    ];

    protected $fillable = [
        'player_id',
        'team_id',
        'season_id',
        'squad_number',
        'position',
        'joined_on',
        'left_on',
        'is_captain',
    ];

    protected function casts(): array
    {
        return [
            'joined_on' => 'date',
            'left_on' => 'date',
            'is_captain' => 'boolean',
        ];
    }

    public function scopeForFixture(Builder $query, Fixture $fixture, int $teamId): Builder
    {
        $date = $fixture->scheduled_at->toDateString();

        return $query->where('season_id', $fixture->season_id)
            ->whereIn('team_id', [$fixture->home_team_id, $fixture->away_team_id])
            ->where('team_id', $teamId)
            ->whereDate('joined_on', '<=', $date)
            ->where(fn (Builder $query) => $query->whereNull('left_on')->orWhereDate('left_on', '>=', $date));
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class)->withTrashed();
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class)->withTrashed();
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class)->withTrashed();
    }
}
