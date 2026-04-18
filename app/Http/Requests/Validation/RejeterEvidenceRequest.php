<?php

namespace App\Http\Requests\Validation;

use Illuminate\Foundation\Http\FormRequest;

class RejeterEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('rejeter', $this->route('evidence'));
    }

    public function rules(): array
    {
        return [
            'commentaire' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'commentaire.required' => 'Un commentaire est obligatoire en cas de rejet.',
            'commentaire.min'      => 'Le commentaire doit faire au moins 5 caractères.',
        ];
    }
}