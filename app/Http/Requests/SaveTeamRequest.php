<?php

namespace App\Http\Requests;

use App\Models\Team;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveTeamRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can($this->route('team') ? 'update' : 'create', $this->route('team') ?? Team::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::rulesFor($this->route('team'));
    }

    public static function rulesFor(?Team $team = null): array
    {
        return ['name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('teams', 'slug')->ignore($team)],
            'city' => ['required', 'string', 'max:255'],
            'venue_id' => ['nullable', 'integer', Rule::exists('venues', 'id')->where(function ($query) use ($team): void {
                $query->whereNull('deleted_at')->when($team?->venue_id, fn ($venues) => $venues->orWhere('id', $team->venue_id));
            })],
            'founded_year' => ['nullable', 'integer', 'between:1800,'.now()->year]];
    }

    public static function normalize(array $data): array
    {
        $data = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $data);
        if (is_string($data['name'] ?? null) && blank($data['slug'] ?? null)) {
            $data['slug'] = Str::slug($data['name']);
        }

        return array_map(fn ($value) => $value === '' ? null : $value, $data);
    }

    public function messages(): array
    {
        return ['name.required' => __('Introduce el nombre del equipo.'), 'name.string' => __('El nombre debe ser texto.'),
            'name.max' => __('El nombre admite hasta 255 caracteres.'), 'city.required' => __('Introduce la ciudad.'),
            'city.string' => __('La ciudad debe ser texto.'), 'city.max' => __('La ciudad admite hasta 255 caracteres.'),
            'slug.required' => __('Introduce un identificador válido.'), 'slug.alpha_dash' => __('Usa letras, números y guiones en el identificador.'),
            'slug.unique' => __('Ya existe un equipo con ese identificador.'), 'venue_id.exists' => __('Selecciona una sede disponible.'),
            'venue_id.integer' => __('Selecciona una sede válida.'), 'founded_year.integer' => __('El año debe ser un número entero.'),
            'founded_year.between' => __('Indica un año de fundación válido.')];
    }
}
