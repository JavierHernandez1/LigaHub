<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordResult', $this->route('fixture'));
    }

    public function rules(): array
    {
        return [
            'home_score' => ['required', 'integer', 'between:0,255'],
            'away_score' => ['required', 'integer', 'between:0,255'],
        ];
    }
}
