<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SeasonOperationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('competition')) ?? false;
    }

    public function rules(): array
    {
        return [
            'matchday' => $this->routeIs('competitions.seasons.operations.review') ? [
                'required', 'integer', 'between:1,65535',
                Rule::exists('fixtures', 'matchday')->where('season_id', $this->route('season')->id)->whereNull('deleted_at'),
            ] : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['matchday.required' => 'Indica la jornada que quieres revisar.',
            'matchday.exists' => 'La jornada no tiene partidos en esta temporada.',
            'matchday.integer' => __('La jornada debe ser un número entero.'),
            'matchday.between' => __('La jornada debe estar entre 1 y 65535.')];
    }

    protected function getRedirectUrl(): string
    {
        return route('competitions.seasons.operations.show', [$this->route('competition'), $this->route('season')]);
    }
}
