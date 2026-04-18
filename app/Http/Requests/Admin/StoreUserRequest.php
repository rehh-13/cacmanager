<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin_it');
    }

    public function rules(): array
    {
        return [
            'nom'               => ['required', 'string', 'max:100'],
            'prenom'            => ['required', 'string', 'max:100'],
            'email'             => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password'          => ['required', 'string', 'min:8'],
            'telephone'         => ['nullable', 'string', 'max:30'],
            'type_compte'       => ['required', 'in:interne,externe'],
            'id_entreprise_cac' => ['nullable', 'integer', 'exists:entreprises_cac,id_entreprise_cac'],
            'statut_compte'     => ['required', 'in:actif,suspendu'],
            'roles'             => ['required', 'array', 'min:1'],
            'roles.*'           => ['string', 'exists:roles,name'],
            'filiale_ids'       => ['nullable', 'array'],
            'filiale_ids.*'     => ['integer', 'exists:filiales,id_filiale'],
        ];
    }
}