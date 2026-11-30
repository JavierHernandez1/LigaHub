<?php

namespace App\Models;

use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'venue_id',
        'name',
        'slug',
        'city',
        'founded_year',
    ];

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function players(): BelongsToMany
    {
        return $this->belongsToMany(Player::class)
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

    public function coaches(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_coach');
    }

    public function scopeManagedBy(Builder $query, User $coach): Builder
    {
        return $query->whereHas('coaches', fn (Builder $users) => $users->whereKey($coach->id)->withRole('coach'));
    }

    public function squadMemberships(): HasMany
    {
        return $this->hasMany(PlayerTeam::class);
    }

    public function scopeWithSeasonActivity(Builder $query, int $seasonId): Builder
    {
        $inSeason = fn (Builder $related) => $related->where('season_id', $seasonId);
        $completed = fn (Builder $matches) => $inSeason($matches)->withStatus('completed');
        $pending = fn (Builder $matches) => $inSeason($matches)->whereIn('status', ['scheduled', 'postponed']);

        return $query->where(fn (Builder $teams) => $teams
            ->whereHas('squadMemberships', $inSeason)
            ->orWhereHas('homeFixtures', $inSeason)->orWhereHas('awayFixtures', $inSeason))
            ->withCount([
                'squadMemberships as affiliated_players' => $inSeason,
                'homeFixtures as home_completed' => $completed,
                'awayFixtures as away_completed' => $completed,
                'homeFixtures as home_pending' => $pending,
                'awayFixtures as away_pending' => $pending,
            ]);
    }

    public function homeFixtures(): HasMany
    {
        return $this->hasMany(Fixture::class, 'home_team_id');
    }

    public function awayFixtures(): HasMany
    {
        return $this->hasMany(Fixture::class, 'away_team_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class);
    }
}
