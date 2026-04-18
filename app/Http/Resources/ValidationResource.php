<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ValidationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id_validation,
            'niveau'            => $this->niveau_validation,
            'decision'          => $this->decision,
            'commentaire'       => $this->commentaire,
            'validated_at'      => $this->validated_at->toIso8601String(),

            'validateur' => $this->whenLoaded('validateur', fn() => [
                'id'        => $this->validateur->id,
                'full_name' => $this->validateur->full_name,
            ]),

            'evidence' => $this->whenLoaded('evidence', fn() => [
                'id'           => $this->evidence->id_evidence,
                'nom_original' => $this->evidence->nom_original,
                'version'      => $this->evidence->version,
            ]),
        ];
    }
}