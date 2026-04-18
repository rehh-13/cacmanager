<?php

namespace App\Services;

use App\Models\Audit;
use App\Models\RapportAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RapportService
{
    /**
     * Génère un rapport intermédiaire (l'audit reste ouvert).
     */
    public function genererIntermediaire(
        Audit $audit,
        User $auteur,
        string $titre,
        string $contenu,
        ?string $synthese = null
    ): RapportAudit {
        return RapportAudit::create([
            'id_audit'     => $audit->id_audit,
            'type_rapport' => 'Mi-Parcours',
            'titre'        => $titre,
            'contenu'      => $contenu,
            'synthese'     => $synthese,
            'generated_by' => $auteur->id,
            'generated_at' => now(),
        ]);
    }

    /**
     * Génère le rapport final et clôture l'audit.
     *
     * @throws RuntimeException si un rapport final existe déjà
     * @throws InvalidArgumentException si la conclusion est invalide
     */
    public function genererFinal(
        Audit $audit,
        User $auteur,
        string $titre,
        string $contenu,
        string $conclusion,
        ?string $synthese = null
    ): RapportAudit {
        if (! in_array($conclusion, ['conforme', 'non_conforme'])) {
            throw new InvalidArgumentException(
                "La conclusion doit être 'conforme' ou 'non_conforme'."
            );
        }

        if ($audit->rapportFinal() !== null) {
            throw new RuntimeException(
                "Un rapport final existe déjà pour cet audit."
            );
        }

        return DB::transaction(function () use ($audit, $auteur, $titre, $contenu, $conclusion, $synthese) {
            $rapport = RapportAudit::create([
                'id_audit'     => $audit->id_audit,
                'type_rapport' => 'final',
                'conclusion'   => $conclusion,
                'titre'        => $titre,
                'contenu'      => $contenu,
                'synthese'     => $synthese,
                'generated_by' => $auteur->id,
                'generated_at' => now(),
            ]);

            // Mise à jour du statut de l'audit selon la conclusion
            $audit->update([
                'statut_audit' => $conclusion === 'conforme' ? 'approuve' : 'non_conforme',
                'cloture_at'   => now(),
            ]);

            return $rapport;
        });
    }
}