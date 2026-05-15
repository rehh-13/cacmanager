<?php

namespace App\Services;

use App\Exceptions\AutoValidationInterditeException;
use App\Models\Evidence;
use App\Models\User;
use App\Models\Validation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ValidationService
{
    /**
     * Valide une évidence.
     *
     * @throws AutoValidationInterditeException si l'utilisateur tente de valider sa propre évidence
     */
    public function valider(
        Evidence $evidence,
        User $validateur,
        ?string $commentaire = null
    ): Validation {
        $this->guardAutoValidation($evidence, $validateur);

        return DB::transaction(function () use ($evidence, $validateur, $commentaire) {
            $validation = Validation::create([
                'id_evidence'       => $evidence->id_evidence,
                'validated_by'      => $validateur->id,
                'niveau_validation' => 'it',
                'decision'          => 'valide',
                'commentaire'       => $commentaire,
                'validated_at'      => now(),
            ]);

            $evidence->valider();

            // Mettre à jour le statut du besoin si sa première évidence est validée
            $besoin = $evidence->besoin;
            if ($besoin->statut_besoin === 'brouillon') {
                $besoin->update(['statut_besoin' => 'publie']);
            }

            $audit = $besoin->audit;
            if ($audit && $audit->statut_audit === 'en_preparation') {
                $audit->update(['statut_audit' => 'en_validation']);
            }

            return $validation;
        });
    }

    /**
     * Rejette une évidence (commentaire obligatoire).
     *
     * @throws InvalidArgumentException si le commentaire est vide
     * @throws AutoValidationInterditeException si l'utilisateur tente de rejeter sa propre évidence
     */
    public function rejeter(
        Evidence $evidence,
        User $validateur,
        string $commentaire
    ): Validation {
        $commentaire = trim($commentaire);

        if ($commentaire === '') {
            throw new InvalidArgumentException(
                "Le commentaire est obligatoire en cas de rejet."
            );
        }

        $this->guardAutoValidation($evidence, $validateur);

        return DB::transaction(function () use ($evidence, $validateur, $commentaire) {
            $validation = Validation::create([
                'id_evidence'       => $evidence->id_evidence,
                'validated_by'      => $validateur->id,
                'niveau_validation' => 'it',
                'decision'          => 'refuse',
                'commentaire'       => $commentaire,
                'validated_at'      => now(),
            ]);

            $evidence->rejeter();

            return $validation;
        });
    }

    /**
     * Garde-fou : un utilisateur ne peut pas valider sa propre évidence.
     */
    protected function guardAutoValidation(Evidence $evidence, User $validateur): void
    {
        if ($evidence->uploaded_by === $validateur->id) {
            throw new AutoValidationInterditeException();
        }
    }
}