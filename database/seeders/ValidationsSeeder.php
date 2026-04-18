<?php

namespace Database\Seeders;

use App\Models\Evidence;
use App\Models\User;
use App\Services\ValidationService;
use Illuminate\Database\Seeder;

class ValidationsSeeder extends Seeder
{
    public function run(ValidationService $validationService): void
    {
        $auditeur = User::where('email', 'auditeur@cac-app.test')->first();

        // ─── Évidence v1 de B-001 (rejetée) ────────────
        // On crée une trace de rejet historique
        $evidenceV1 = Evidence::where('nom_original', 'PSSI_v1.pdf')->first();
        if ($evidenceV1 && ! $evidenceV1->validations()->exists()) {
            $validationService->rejeter(
                $evidenceV1,
                $auditeur,
                "Document non signé par la direction. Merci de fournir une version paraphée."
            );
        }

        // ─── Évidence v2 de B-001 (validée) ────────────
        $evidenceV2 = Evidence::where('nom_original', 'PSSI_v2_signee.pdf')->first();
        if ($evidenceV2 && ! $evidenceV2->validations()->exists()) {
            $validationService->valider(
                $evidenceV2,
                $auditeur,
                "Document conforme. Signature et tampon présents."
            );
        }

        // ─── Évidence de B-002 reste en attente (aucune validation) ───
    }
}