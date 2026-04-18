<?php

namespace Database\Seeders;

use App\Models\Audit;
use App\Models\Besoin;
use App\Models\Evidence;
use App\Models\Observation;
use App\Models\Recommandation;
use App\Models\User;
use App\Services\RapportService;
use Illuminate\Database\Seeder;

class ObservationsRapportsSeeder extends Seeder
{
    public function run(RapportService $rapportService): void
    {
        $cac       = User::where('email', 'cac@deloitte.test')->first();
        $itFiliale = User::where('email', 'it.ci@cac-app.test')->first();

        $auditCi = Audit::where('reference_audit', 'AUD-2025-CI-001')->first();
        if (! $auditCi) {
            return;
        }

        $besoin1 = Besoin::where('reference_besoin', 'B-001')
            ->where('id_audit', $auditCi->id_audit)->first();
        $besoin2 = Besoin::where('reference_besoin', 'B-002')
            ->where('id_audit', $auditCi->id_audit)->first();
        $besoin3 = Besoin::where('reference_besoin', 'B-003')
            ->where('id_audit', $auditCi->id_audit)->first();

        // ─── Observation 1 : remarque mineure sur la PSSI ───
        Observation::create([
            'id_audit'         => $auditCi->id_audit,
            'id_besoin'        => $besoin1?->id_besoin,
            'type_observation' => 'remarque',
            'niveau_risque'    => 'faible',
            'titre'            => 'PSSI à actualiser',
            'description'      => 'La PSSI fournie est conforme mais date de plus de 18 mois. Recommandé de planifier une révision annuelle.',
            'created_by'       => $cac->id,
        ]);

        // ─── Observation 2 : recommandation sur les habilitations ───
        Observation::create([
            'id_audit'         => $auditCi->id_audit,
            'id_besoin'        => $besoin2?->id_besoin,
            'type_observation' => 'recommandation',
            'niveau_risque'    => 'moyen',
            'titre'            => 'Mise en place d\'une revue trimestrielle des habilitations',
            'description'      => 'La matrice fournie montre l\'absence de processus de revue régulière. Recommandation de mettre en place une revue trimestrielle des droits sur les applications critiques.',
            'created_by'       => $cac->id,
        ]);

        // ─── Observation 3 : non-conformité critique sur le PCA ───
        Observation::create([
            'id_audit'         => $auditCi->id_audit,
            'id_besoin'        => $besoin3?->id_besoin,
            'type_observation' => 'non_conformite',
            'niveau_risque'    => 'critique',
            'titre'            => 'Absence de test de bascule du PCA',
            'description'      => 'Aucun test de bascule du PCA n\'a été réalisé sur les 24 derniers mois. Risque majeur en cas de sinistre.',
            'created_by'       => $cac->id,
        ]);

        // ─── Rapport intermédiaire ─────────────────────
        $rapportService->genererIntermediaire(
            $auditCi,
            $cac,
            'Rapport intermédiaire - Audit IT 2025 NSIA CI',
            "Synthèse des premières observations à mi-parcours.\n\nLes contrôles relatifs à la PSSI et aux habilitations ont été passés en revue. Une non-conformité critique a été identifiée sur le PCA.",
            'Audit en cours - 1 non-conformité critique identifiée.'
        );

        // ─── Audit 2024 (déjà clôturé) : on ajoute un rapport final + recommandations ───
        $audit2024 = Audit::where('reference_audit', 'AUD-2024-CI-001')->first();
        if ($audit2024) {
            // On crée directement le rapport (sans passer par le service car l'audit
            // est déjà clôturé et on veut juste de la donnée historique)
            $rapport2024 = \App\Models\RapportAudit::create([
                'id_audit'     => $audit2024->id_audit,
                'type_rapport' => 'final',
                'conclusion'   => 'non_conforme',
                'titre'        => 'Rapport final - Audit IT 2024 NSIA CI',
                'contenu'      => 'Audit clôturé avec 2 non-conformités majeures qui ont donné lieu à recommandations.',
                'synthese'     => 'Audit non conforme - 2 recommandations à appliquer.',
                'generated_by' => $cac->id,
                'generated_at' => '2024-12-15 14:00:00',
            ]);

            Recommandation::create([
                'id_rapport'      => $rapport2024->id_rapport,
                'titre'           => 'Mettre en place un PCA testé annuellement',
                'description'     => 'Le PCA doit faire l\'objet d\'un test de bascule complet au moins une fois par an, avec rapport documenté.',
                'niveau_priorite' => 'critique',
                'statut'          => 'en_cours',
                'responsable_id'  => $itFiliale->id,
                'date_echeance'   => '2025-06-30',
            ]);

            Recommandation::create([
                'id_rapport'      => $rapport2024->id_rapport,
                'titre'           => 'Formaliser la procédure de revue des habilitations',
                'description'     => 'Rédiger et faire valider une procédure de revue trimestrielle des habilitations applicatives.',
                'niveau_priorite' => 'haute',
                'statut'          => 'ouverte',
                'responsable_id'  => $itFiliale->id,
                'date_echeance'   => '2025-09-30',
            ]);
        }
    }
}