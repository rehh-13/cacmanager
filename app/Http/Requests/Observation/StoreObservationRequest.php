<?php

namespace App\Http\Requests\Observation;

use App\Models\Observation;
use Illuminate\Foundation\Http\FormRequest;

class StoreObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Observation::class);
    }

    public function rules(): array
    {
        return [
            'id_audit'         => ['required', 'integer', 'exists:audits,id_audit'],
            'id_besoin'        => ['nullable', 'integer', 'exists:besoins,id_besoin'],
            'id_evidence'      => ['nullable', 'integer', 'exists:evidences,id_evidence'],
            'type_observation' => ['required', 'in:remarque,recommandation,non_conformite'],
            'niveau_risque'    => ['required', 'in:faible,moyen,eleve,critique'],
            'titre'            => ['required', 'string', 'max:255'],
            'description'      => ['required', 'string', 'max:5000'],
        ];
    }
}