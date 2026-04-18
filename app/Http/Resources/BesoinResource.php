<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BesoinResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id_besoin,
            'reference'        => $this->reference_besoin,
            'intitule'         => $this->intitule,
            'description'      => $this->description,
            'statut'           => $this->statut_besoin,
            'verrouille'       => $this->verrouille,
            'is_modifiable'    => $this->isModifiable(),
            'date_echeance'    => $this->date_echeance?->toIso8601String(),
            'created_at'       => $this->created_at->toIso8601String(),

            'audit' => $this->whenLoaded('audit', fn() => [
                'id'        => $this->audit->id_audit,
                'reference' => $this->audit->reference_audit,
                'statut'    => $this->audit->statut_audit,
            ]),

            'createur' => $this->whenLoaded('createur', fn() => [
                'id'        => $this->createur->id,
                'full_name' => $this->createur->full_name,
            ]),

            'responsable_it' => $this->whenLoaded('responsableIt', fn() => $this->responsableIt ? [
                'id'        => $this->responsableIt->id,
                'full_name' => $this->responsableIt->full_name,
            ] : null),

            'evidences_count' => $this->whenCounted('evidences'),
            'evidence_active' => $this->whenLoaded('evidences', function () {
                $active = $this->evidences->firstWhere('is_active', true);
                return $active ? new EvidenceResource($active) : null;
            }),
        ];
    }
}