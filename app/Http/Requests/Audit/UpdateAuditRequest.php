<?php

namespace App\Http\Requests\Audit;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('audit'));
    }

    public function rules(): array
    {
        return [
            'description'  => ['sometimes', 'nullable', 'string', 'max:5000'],
            'type_audit'   => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}