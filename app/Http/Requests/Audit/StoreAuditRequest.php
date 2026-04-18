<?php

namespace App\Http\Requests\Audit;

use App\Models\Audit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Audit::class);
    }

    public function rules(): array
    {
        return [
            'id_periode'      => ['required', 'integer', 'exists:periodes_audit,id_periode'],
            'id_filiale'      => ['required', 'integer', 'exists:filiales,id_filiale'],
            'id_equipe_cac'   => ['required', 'integer', 'exists:equipes_cac,id_equipe_cac'],
            'reference_audit' => ['required', 'string', 'max:50', Rule::unique('audits', 'reference_audit')],
            'type_audit'      => ['nullable', 'string', 'max:50'],
            'description'     => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_periode.exists'        => 'La période sélectionnée n\'existe pas.',
            'id_filiale.exists'        => 'La filiale sélectionnée n\'existe pas.',
            'reference_audit.unique'   => 'Cette référence d\'audit est déjà utilisée.',
        ];
    }
}