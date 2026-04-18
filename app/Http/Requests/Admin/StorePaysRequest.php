<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaysRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin_it');
    }

    public function rules(): array
    {
        return [
            'code_iso' => ['required', 'string', 'size:3', 'alpha', 'uppercase', Rule::unique('pays', 'code_iso')],
            'libelle'  => ['required', 'string', 'max:100'],
            'statut'   => ['required', 'in:actif,inactif'],
        ];
    }

    public function messages(): array
    {
        return [
            'code_iso.size'   => 'Le code ISO doit faire exactement 3 caractères.',
            'code_iso.alpha'  => 'Le code ISO ne doit contenir que des lettres.',
            'code_iso.unique' => 'Ce code ISO existe déjà.',
        ];
    }
}