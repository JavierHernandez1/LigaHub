<?php

namespace App\Http\Requests;

use App\Models\Competition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCompetitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Competition::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalize($this->all()));
    }

    public function rules(): array
    {
        return self::rulesFor($this->route('competition'));
    }

    public static function normalize(array $data): array
    {
        $data = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $data);
        if (is_string($data['name'] ?? null) && blank($data['slug'] ?? null)) {
            $data['slug'] = Str::slug($data['name']);
        }

        return $data;
    }

    public static function rulesFor(?Competition $competition = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('competitions', 'slug')->ignore($competition)],
            'description' => ['nullable', 'string', 'max:10000'],
            'type' => ['required', 'string', 'max:50', Rule::in(array_keys(Competition::TYPES))],
            'organizer' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Introduce el nombre de la competición.'),
            'name.string' => __('El nombre debe ser texto.'),
            'name.max' => __('El nombre admite hasta 255 caracteres.'),
            'slug.required' => __('Introduce un identificador o escribe un nombre que permita generarlo.'),
            'slug.alpha_dash' => __('El identificador solo admite letras, números, guiones y guiones bajos.'),
            'slug.unique' => __('Ya existe una competición con ese identificador.'),
            'type.in' => __('Selecciona liga, copa o torneo.'),
        ];
    }
}
