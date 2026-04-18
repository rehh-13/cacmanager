<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaysRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin_it');
    }

    public function rules(): array
    {
        $paysId = $this->route('pay')->id_pays;

        return [
            'code_iso' => ['required', 'string', 'size:3', 'alpha', Rule::unique('pays', 'code_iso')->ignore($paysId, 'id_pays')],
            'libelle'  => ['required', 'string', 'max:100'],
            'statut'   => ['required', 'in:actif,inactif'],
        ];
    }
}