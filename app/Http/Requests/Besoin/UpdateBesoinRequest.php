<?php

namespace App\Http\Requests\Besoin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBesoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('cac');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'responsable_it_id' => $this->responsable_it_id ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'intitule'          => ['sometimes', 'required', 'string', 'max:255'],
            'description'       => ['sometimes', 'required', 'string', 'max:5000'],
            'date_echeance'     => ['sometimes', 'nullable', 'date'],
            'responsable_it_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
        ];
    }
}