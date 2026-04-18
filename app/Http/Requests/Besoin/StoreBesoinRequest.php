<?php

namespace App\Http\Requests\Besoin;

use Illuminate\Foundation\Http\FormRequest;

class StoreBesoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin_it', 'gestionnaire_audit', 'cac']);
    }

    public function rules(): array
    {
        return [
            'id_audit'          => ['required', 'integer', 'exists:audits,id_audit'],
            'reference_besoin'  => ['required', 'string', 'max:50'],
            'intitule'          => ['required', 'string', 'max:255'],
            'description'       => ['nullable', 'string', 'max:5000'],
            'date_echeance'     => ['required', 'date'],
            'responsable_it_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}