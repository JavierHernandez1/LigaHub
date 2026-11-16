<?php

namespace App\Models;

use Database\Factories\FixtureFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Fixture extends Model
{
    /** @use HasFactory<FixtureFactory> */
    use HasFactory, SoftDeletes;

    public const STATUSES = ['scheduled', 'completed', 'postponed', 'cancelled'];

    protected $fillable = [
        'season_id',
        'home_team_id',
        'away_team_id',
        'venue_id',
        'referee_id',
        'matchday',
        'scheduled_at',
        'status',
        'home_score',
        'away_score',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'referee_id' => 'integer',
        ];
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id')->withTrashed();
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id')->withTrashed();
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function referee(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class);
    }

    public function scopeInvolvingTeam(Builder $query, int $teamId): Builder
    {
        return $query->where(fn (Builder $match) => $match
            ->where('home_team_id', $teamId)->orWhere('away_team_id', $teamId));
    }

    public function scopeScheduledBetween(Builder $query, ?string $from, ?string $until): Builder
    {
        return $query
            ->when($from, fn (Builder $matches) => $matches->where('scheduled_at', '>=', $from.' 00:00:00'))
            ->when($until, fn (Builder $matches) => $matches->where('scheduled_at', '<=', $until.' 23:59:59'));
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeAssignedTo(Builder $query, User $referee): Builder
    {
        return $query->where('referee_id', $referee->id);
    }
}
