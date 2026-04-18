<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvidenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id_evidence,
            'titre'           => $this->titre,
            'commentaire'     => $this->commentaire,
            'nom_original'    => $this->nom_original,
            'mime_type'       => $this->mime_type,
            'taille_octets'   => $this->taille_octets,
            'taille_humaine'  => $this->tailleHumaine(),
            'checksum'        => $this->checksum_sha256,
            'version'         => $this->version,
            'is_active'       => $this->is_active,
            'statut'          => $this->statut_evidence,
            'is_read_only'    => $this->isReadOnly(),
            'uploaded_at'     => $this->uploaded_at->toIso8601String(),

            'uploader' => $this->whenLoaded('uploader', fn() => [
                'id'        => $this->uploader->id,
                'full_name' => $this->uploader->full_name,
            ]),

            'besoin' => $this->whenLoaded('besoin', fn() => [
                'id'        => $this->besoin->id_besoin,
                'reference' => $this->besoin->reference_besoin,
                'intitule'  => $this->besoin->intitule,
            ]),

            'derniere_validation' => $this->whenLoaded('validations', function () {
                $derniere = $this->validations->sortByDesc('validated_at')->first();
                return $derniere ? [
                    'decision'    => $derniere->decision,
                    'commentaire' => $derniere->commentaire,
                    'validated_at' => $derniere->validated_at->toIso8601String(),
                    'validateur'  => $derniere->validateur ? $derniere->validateur->full_name : null,
                ] : null;
            }),
        ];
    }
}