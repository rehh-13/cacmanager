<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ObservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id_observation,
            'type'           => $this->type_observation,
            'niveau_risque'  => $this->niveau_risque,
            'titre'          => $this->titre,
            'description'    => $this->description,
            'is_critique'    => $this->isCritique(),
            'created_at'     => $this->created_at->toIso8601String(),

            'audit' => $this->whenLoaded('audit', fn() => [
                'id'        => $this->audit->id_audit,
                'reference' => $this->audit->reference_audit,
            ]),

            'besoin' => $this->whenLoaded('besoin', fn() => $this->besoin ? [
                'id'        => $this->besoin->id_besoin,
                'reference' => $this->besoin->reference_besoin,
                'intitule'  => $this->besoin->intitule,
            ] : null),

            'createur' => $this->whenLoaded('createur', fn() => [
                'id'        => $this->createur->id,
                'full_name' => $this->createur->full_name,
            ]),
        ];
    }
}