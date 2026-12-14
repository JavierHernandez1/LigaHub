<?php

namespace App\Http\Requests;

use App\Models\Player;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePlayerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can($this->route('player') ? 'update' : 'create', $this->route('player') ?? Player::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::rulesFor($this->route('player'));
    }

    public static function rulesFor(?Player $player = null): array
    {
        return ['first_name' => ['required', 'string', 'max:255'], 'last_name' => ['required', 'string', 'max:255'],
            'document_number' => ['nullable', 'string', 'max:64', Rule::unique('players', 'document_number')->ignore($player)],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'preferred_foot' => ['required', Rule::in(['right', 'left', 'both'])]];
    }

    public static function normalize(array $data): array
    {
        return array_map(fn ($value) => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $data);
    }

    public function messages(): array
    {
        return ['first_name.required' => __('Introduce el nombre del jugador.'), 'last_name.required' => __('Introduce los apellidos.'),
            'first_name.string' => __('El nombre debe ser texto.'), 'last_name.string' => __('Los apellidos deben ser texto.'),
            'first_name.max' => __('El nombre admite hasta 255 caracteres.'), 'last_name.max' => __('Los apellidos admiten hasta 255 caracteres.'),
            'document_number.unique' => __('Ya existe una ficha con ese documento.'), 'document_number.string' => __('El documento debe ser texto.'),
            'document_number.max' => __('El documento admite hasta 64 caracteres.'), 'birth_date.date_format' => __('Introduce una fecha de nacimiento válida.'),
            'birth_date.before_or_equal' => __('La fecha de nacimiento no puede ser futura.'), 'preferred_foot.in' => __('Selecciona derecho, izquierdo o ambos.'),
            'preferred_foot.required' => __('Selecciona el pie preferido.')];
    }
}
