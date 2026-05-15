<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEntrepriseCacRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin_it');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'pays_siege' => $this->pays_siege ?: null,
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('entreprise_cac')->id_entreprise_cac;

        return [
            'raison_sociale' => ['required', 'string', 'max:150', Rule::unique('entreprises_cac', 'raison_sociale')->ignore($id, 'id_entreprise_cac')],
            'pays_siege'     => ['nullable', 'integer', 'exists:pays,id_pays'],
            'statut'         => ['required', 'in:active,inactive'],
        ];
    }
}