<?php

namespace App\Models;

use Database\Factories\CompetitionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Competition extends Model
{
    /** @use HasFactory<CompetitionFactory> */
    use HasFactory, SoftDeletes;

    public const TYPES = ['league' => 'Liga', 'cup' => 'Copa', 'tournament' => 'Torneo'];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'type',
        'organizer',
    ];

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeActiveOn(Builder $query, string $day): Builder
    {
        return $query->whereHas('seasons', fn (Builder $seasons) => $seasons->activeOn($day));
    }
}
