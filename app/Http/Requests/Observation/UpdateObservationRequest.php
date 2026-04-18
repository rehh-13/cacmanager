<?php

namespace App\Http\Requests\Observation;

use Illuminate\Foundation\Http\FormRequest;

class UpdateObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('observation'));
    }

    public function rules(): array
    {
        return [
            'type_observation' => ['sometimes', 'in:remarque,recommandation,non_conformite'],
            'niveau_risque'    => ['sometimes', 'in:faible,moyen,eleve,critique'],
            'titre'            => ['sometimes', 'required', 'string', 'max:255'],
            'description'      => ['sometimes', 'required', 'string', 'max:5000'],
        ];
    }
}