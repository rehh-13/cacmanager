<?php

namespace App\Http\Requests\Rapport;

use Illuminate\Foundation\Http\FormRequest;

class StoreRapportIntermediaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('genererPour', [\App\Models\RapportAudit::class, $this->route('audit')]);
    }

    public function rules(): array
    {
        return [
            'titre'    => ['required', 'string', 'max:255'],
            'contenu'  => ['required', 'string', 'max:50000'],
            'synthese' => ['nullable', 'string', 'max:2000'],
        ];
    }
}