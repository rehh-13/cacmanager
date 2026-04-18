<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AddMembreEquipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin_it', 'gestionnaire_audit']);
    }

    public function rules(): array
    {
        return [
            'user_id'     => ['required', 'integer', 'exists:users,id'],
            'role_equipe' => ['required', 'in:associe,manager,senior,junior'],
            'is_lead'     => ['nullable', 'boolean'],
        ];
    }
}