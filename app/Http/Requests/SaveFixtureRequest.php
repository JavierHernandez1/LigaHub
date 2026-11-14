<?php

namespace App\Http\Requests;

use App\Models\Fixture;
use App\Models\Season;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $data = $validator->validated();
            $season = Season::findOrFail($data['season_id']);
            if ($data['date'] < $season->starts_on->toDateString() || $data['date'] > $season->ends_on->toDateString()) {
                $validator->errors()->add('date', 'La fecha debe quedar dentro de la temporada.');
            }

            $fixture = $this->route('fixture');
            if (Fixture::withTrashed()->where(collect($data)->only(['season_id', 'home_team_id', 'away_team_id', 'matchday'])->all())
                ->when($fixture, fn ($query) => $query->whereKeyNot($fixture->id))->exists()) {
                $validator->errors()->add('matchday', 'Ya existe ese cruce en la jornada y temporada.');
            }

            if ($fixture?->events()->exists() && (
                $fixture->season_id !== (int) $data['season_id']
                || $fixture->home_team_id !== (int) $data['home_team_id']
                || $fixture->away_team_id !== (int) $data['away_team_id']
                || $fixture->scheduled_at->toDateString() !== $data['date']
            )) {
                $validator->errors()->add('date', 'El acta existente fija la fecha, los equipos y la temporada.');
            }
        }];
    }

    public function fixtureData(): array
    {
        return [
            ...$this->safe()->except(['date', 'time']),
            'scheduled_at' => $this->validated('date').' '.$this->validated('time'),
        ];
    }
}
