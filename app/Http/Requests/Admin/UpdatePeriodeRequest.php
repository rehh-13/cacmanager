<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin_it', 'gestionnaire_audit']);
    }

    public function rules(): array
    {
        return [
            'id_pays'         => ['sometimes', 'required', 'integer', 'exists:pays,id_pays'],
            'libelle_periode' => ['sometimes', 'required', 'string', 'max:150'],
            'date_debut'      => ['sometimes', 'required', 'date'],
            'date_fin'        => ['sometimes', 'required', 'date', 'after:date_debut'],
            'statut_periode'  => ['sometimes', 'required', 'in:preparation,validation_interne,disponible_cac,cloturee'],
        ];
    }
}