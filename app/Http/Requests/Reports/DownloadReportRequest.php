<?php

namespace App\Http\Requests\Reports;

use App\Http\Requests\FixtureFiltersRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DownloadReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::rulesFor((string) $this->route('report'), $this->user(), $this->filled('from'));
    }

    public static function rulesFor(string $report, ?User $user, bool $hasFrom): array
    {
        return [...FixtureFiltersRequest::rulesFor($user, $hasFrom),
            'competition' => ['required', 'integer', Rule::exists('competitions', 'id')->withoutTrashed()],
            'season' => ['required', 'integer', Rule::exists('seasons', 'id')->withoutTrashed()],
            'team' => $report === 'season' ? ['prohibited'] : [$report === 'squad' ? 'required' : 'nullable', 'integer', 'exists:teams,id'],
            'matchday' => $report === 'calendar' ? ['nullable', 'integer', 'between:1,65535'] : ['prohibited'],
            ...($report !== 'calendar' ? ['from' => ['prohibited'], 'until' => ['prohibited'], 'status' => ['prohibited']] : []),
            'mine' => ['prohibited']];
    }

    public function messages(): array
    {
        return [...FixtureFiltersRequest::filterMessages(), 'competition.required' => 'Selecciona una competición.',
            'season.required' => 'Selecciona una temporada.', 'team.required' => 'Selecciona un equipo.',
            'competition.exists' => 'Selecciona una competición disponible.', 'season.exists' => 'Selecciona una temporada disponible.',
            'team.exists' => 'Selecciona un equipo disponible.', 'status.in' => 'Selecciona un estado válido.',
            'matchday.integer' => 'La jornada debe ser un número entero.', 'matchday.between' => 'La jornada debe estar entre 1 y 65535.'];
    }
}
