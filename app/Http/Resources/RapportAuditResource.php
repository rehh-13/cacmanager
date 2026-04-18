<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RapportAuditResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id_rapport,
            'type'         => $this->type_rapport,
            'is_final'     => $this->isFinal(),
            'conclusion'   => $this->conclusion,
            'is_conforme'  => $this->isConforme(),
            'titre'        => $this->titre,
            'contenu'      => $this->contenu,
            'synthese'     => $this->synthese,
            'generated_at' => $this->generated_at->toIso8601String(),

            'audit' => $this->whenLoaded('audit', fn() => [
                'id'        => $this->audit->id_audit,
                'reference' => $this->audit->reference_audit,
                'statut'    => $this->audit->statut_audit,
            ]),

            'auteur' => $this->whenLoaded('generePar', fn() => [
                'id'        => $this->generePar->id,
                'full_name' => $this->generePar->full_name,
            ]),
        ];
    }
}