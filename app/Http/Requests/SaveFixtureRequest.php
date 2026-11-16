<?php

namespace App\Http\Requests;

use App\Models\Fixture;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFixtureRequest extends FormRequest
{
    public function authorize(): bool
    {
        $fixture = $this->route('fixture');

        return $this->user()?->can($fixture ? 'update' : 'create', $fixture ?? Fixture::class) ?? false;
    }

    public function rules(): array
    {
        $fixture = $this->route('fixture');
        $team = fn (string $key) => Rule::exists('teams', 'id')->where(
            fn ($query) => $query->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $fixture?->{$key})),
        );

        return [
            'season_id' => ['required', 'integer', Rule::exists('seasons', 'id')->whereNull('deleted_at')],
            'referee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'referee')],
            'home_team_id' => ['required', 'integer', $team('home_team_id')],
            'away_team_id' => ['required', 'integer', 'different:home_team_id', $team('away_team_id')],
            'matchday' => ['required', 'integer', 'between:1,65535'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'status' => ['required', Rule::in(Fixture::STATUSES)],
            'home_score' => ['required_with:away_score', 'nullable', 'integer', 'between:0,255'],
            'away_score' => ['required_with:home_score', 'nullable', 'integer', 'between:0,255'],
        ];
    }

    public function fixtureData(): array
    {
        return [
            ...$this->safe()->except(['date', 'time']),
            'season_id' => $this->integer('season_id'),
            'home_team_id' => $this->integer('home_team_id'),
            'away_team_id' => $this->integer('away_team_id'),
            'scheduled_at' => $this->validated('date').' '.$this->validated('time'),
        ];
    }
}
