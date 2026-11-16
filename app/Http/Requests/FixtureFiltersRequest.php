<?php

namespace App\Http\Requests;

use App\Models\Fixture;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FixtureFiltersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::in(Fixture::STATUSES)],
            'team' => ['nullable', 'integer', 'exists:teams,id'],
            'season' => ['nullable', 'integer', Rule::exists('seasons', 'id')->withoutTrashed()],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
            'mine' => ['sometimes', 'boolean', Rule::prohibitedIf(! $this->user()?->hasRole('referee'))],
        ];
    }
}
