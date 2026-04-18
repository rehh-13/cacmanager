<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreEquipeCacRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin_it', 'gestionnaire_audit']);
    }

    public function rules(): array
    {
        return [
            'id_filiale'        => ['required', 'integer', 'exists:filiales,id_filiale'],
            'id_entreprise_cac' => ['required', 'integer', 'exists:entreprises_cac,id_entreprise_cac'],
            'libelle'           => ['required', 'string', 'max:200'],
        ];
    }
}