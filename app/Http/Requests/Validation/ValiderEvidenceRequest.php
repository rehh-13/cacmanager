<?php

namespace App\Http\Requests\Validation;

use Illuminate\Foundation\Http\FormRequest;

class ValiderEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('valider', $this->route('evidence'));
    }

    public function rules(): array
    {
        return [
            'commentaire' => ['nullable', 'string', 'max:2000'],
        ];
    }
}