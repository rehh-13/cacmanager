<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFilialeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin_it');
    }

    public function rules(): array
    {
        return [
            'id_pays'      => ['required', 'integer', 'exists:pays,id_pays'],
            'type_filiale' => ['required', 'in:assurances,vie'],
            'code_filiale' => ['required', 'string', 'max:50', Rule::unique('filiales', 'code_filiale')],
            'nom_filiale'  => ['required', 'string', 'max:150'],
            'statut'       => ['required', 'in:active,inactive'],
        ];
    }
}