<?php

namespace App\Models;

use Database\Factories\PlayerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Player extends Model
{
    /** @use HasFactory<PlayerFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'document_number',
        'birth_date',
        'preferred_foot',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'user_id' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class)
            ->using(PlayerTeam::class)
            ->withPivot([
                'id',
                'season_id',
                'squad_number',
                'position',
                'joined_on',
                'left_on',
                'is_captain',
            ])
            ->withTimestamps();
    }

    public function squadMemberships(): HasMany
    {
        return $this->hasMany(PlayerTeam::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class);
    }

    public function scopeWithSeasonDiscipline(Builder $query, int $seasonId): Builder
    {
        $cards = fn (Builder $events, string $type) => $events->where('type', $type)
            ->whereHas('fixture', fn (Builder $matches) => $matches
                ->where('season_id', $seasonId)->withStatus('completed'));

        return $query->whereHas('squadMemberships', fn (Builder $memberships) => $memberships->where('season_id', $seasonId))
            ->withCount([
                'events as yellow_cards' => fn (Builder $events) => $cards($events, 'yellow_card'),
                'events as red_cards' => fn (Builder $events) => $cards($events, 'red_card'),
            ]);
    }
}
