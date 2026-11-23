<?php

namespace App\Http\Requests;

use App\Models\Fixture;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FixtureFiltersRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (in_array($this->input('mine'), ['true', 'false'], true)) {
            $this->merge(['mine' => $this->input('mine') === 'true']);
        }
    }

    public function rules(): array
    {
        return self::rulesFor($this->user(), $this->filled('from'));
    }

    public static function rulesFor(?User $user, bool $hasFrom): array
    {
        return [
            'status' => ['nullable', 'string', Rule::in(Fixture::STATUSES)],
            'team' => ['nullable', 'integer', 'exists:teams,id'],
            'season' => ['nullable', 'integer', Rule::exists('seasons', 'id')->withoutTrashed()],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', ...($hasFrom ? ['after_or_equal:from'] : [])],
            'mine' => ['sometimes', 'boolean', Rule::prohibitedIf(! $user?->hasRole('referee'))],
        ];
    }
}
