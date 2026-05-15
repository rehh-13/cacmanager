<?php

namespace App\Http\Requests\Besoin;

use Illuminate\Foundation\Http\FormRequest;

class StoreBesoinRequest extends FormRequest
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
            'id_audit'          => ['required', 'integer', 'exists:audits,id_audit'],
            'reference_besoin'  => ['sometimes', 'nullable', 'string', 'max:50'],
            'intitule'          => ['required', 'string', 'max:255'],
            'description'       => ['required', 'string', 'max:5000'],
            'date_echeance'     => ['nullable', 'date'],
            'responsable_it_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}