<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeLocaleRequest extends FormRequest
{
    public function rules(): array
    {
        return ['locale' => ['required', 'string', Rule::in(['es', 'en'])]];
    }
}
