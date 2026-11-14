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
        if (is_string($name = $this->input('name')) && in_array($this->input('slug'), [null, ''], true)) {
            $this->merge([
                'slug' => Str::slug($name),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('competitions', 'slug')->ignore($this->route('competition'))],
            'description' => ['nullable', 'string', 'max:10000'],
            'type' => ['required', 'string', 'max:50', Rule::in(['league', 'cup', 'tournament'])],
            'organizer' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Introduce el nombre de la competición.',
            'name.string' => 'El nombre debe ser texto.',
            'name.max' => 'El nombre admite hasta 255 caracteres.',
            'slug.required' => 'Introduce un identificador o escribe un nombre que permita generarlo.',
            'slug.alpha_dash' => 'El identificador solo admite letras, números, guiones y guiones bajos.',
            'slug.unique' => 'Ya existe una competición con ese identificador.',
            'type.in' => 'Selecciona liga, copa o torneo.',
        ];
    }
}
