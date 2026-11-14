<?php

namespace App\Http\Requests;

class UpdateCompetitionRequest extends StoreCompetitionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('competition')) ?? false;
    }
}
