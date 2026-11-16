<?php

namespace App\Http\Requests;

use App\Models\PlayerTeam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSquadMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        $membership = $this->route('squadMembership');

        return $membership
            ? $this->user()->can('update', $membership)
            : $this->user()->can('create', [PlayerTeam::class, $this->route('team')]);
    }

    public function rules(): array
    {
        $rules = [
            'squad_number' => ['required', 'integer', 'between:1,99'],
            'position' => ['required', 'string', Rule::in(array_keys(PlayerTeam::POSITIONS))],
            'is_captain' => ['sometimes', 'boolean'],
        ];

        if ($this->route('squadMembership')) {
            return [...$rules, 'left_on' => ['present', 'nullable', 'date_format:Y-m-d']];
        }

        return [
            ...$rules,
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'season_id' => ['required', 'integer', Rule::exists('seasons', 'id')->whereNull('deleted_at')],
            'joined_on' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function membershipData(): array
    {
        return [
            ...$this->validated(),
            'is_captain' => $this->boolean('is_captain'),
        ];
    }
}
