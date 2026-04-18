<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin_it', 'gestionnaire_audit']);
    }

    public function rules(): array
    {
        return [
            'id_pays'         => ['required', 'integer', 'exists:pays,id_pays'],
            'libelle_periode' => ['required', 'string', 'max:150'],
            'date_debut'      => ['required', 'date'],
            'date_fin'        => ['required', 'date', 'after:date_debut'],
            'statut_periode'  => ['required', 'in:preparation,validation_interne,disponible_cac,cloturee'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début.',
        ];
    }
}