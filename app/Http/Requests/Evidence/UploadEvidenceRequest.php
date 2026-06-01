<?php

namespace App\Http\Requests\Evidence;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('evidences.upload');
    }

    public function rules(): array
    {
        $maxKb     = config('cac.evidences.max_size_mb') * 1024;
        $mimeTypes = implode(',', config('cac.evidences.allowed_mimes'));

        return [
            'id_besoin'   => ['required', 'integer', 'exists:besoins,id_besoin'],
            'titre'       => ['nullable', 'string', 'max:255'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
            'fichier'     => [
                'required',
                'file',
                "max:{$maxKb}",
                "mimetypes:{$mimeTypes}",
            ],
        ];
    }

    public function messages(): array
    {
        $maxMb = config('cac.evidences.max_size_mb');
        return [
            'fichier.max'       => "Le fichier ne doit pas dépasser {$maxMb} Mo.",
            'fichier.mimetypes' => 'Format de fichier non autorisé. Types acceptés : PDF, Word, Excel, images (PNG/JPG), ZIP, CSV.',
        ];
    }
}