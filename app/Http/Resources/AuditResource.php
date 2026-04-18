<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id_audit,
            'reference'       => $this->reference_audit,
            'type'            => $this->type_audit,
            'description'     => $this->description,
            'statut'          => $this->statut_audit,
            'is_publie_cac'   => $this->isPublieCac(),
            'is_read_only'    => $this->isReadOnly(),
            'publie_at'       => $this->publie_at?->toIso8601String(),
            'cloture_at'      => $this->cloture_at?->toIso8601String(),
            'created_at'      => $this->created_at->toIso8601String(),

            // Relations chargées à la demande (évite N+1)
            'periode' => $this->whenLoaded('periode', fn() => [
                'id'      => $this->periode->id_periode,
                'libelle' => $this->periode->libelle_periode,
                'statut'  => $this->periode->statut_periode,
            ]),

            'filiale' => $this->whenLoaded('filiale', fn() => [
                'id'        => $this->filiale->id_filiale,
                'code'      => $this->filiale->code_filiale,
                'nom'       => $this->filiale->nom_filiale,
            ]),

            'equipe_cac' => $this->whenLoaded('equipeCac', fn() => [
                'id'      => $this->equipeCac->id_equipe_cac,
                'libelle' => $this->equipeCac->libelle,
            ]),

            'createur' => $this->whenLoaded('createur', fn() => [
                'id'        => $this->createur->id,
                'full_name' => $this->createur->full_name,
            ]),

            // Compteurs
            'besoins_count'      => $this->whenCounted('besoins'),
            'observations_count' => $this->whenCounted('observations'),
        ];
    }
}