<?php

namespace Database\Seeders;

use App\Models\Audit;
use App\Models\Besoin;
use App\Models\EquipeCac;
use App\Models\PeriodeAudit;
use App\Models\User;
use Illuminate\Database\Seeder;

class AuditsBesoinsSeeder extends Seeder
{
    public function run(): void
    {
        $admin     = User::where('email', 'admin@cac-app.test')->first();
        $cac       = User::where('email', 'cac@deloitte.test')->first();
        $itFiliale = User::where('email', 'it.ci@cac-app.test')->first();

        // ─── Audit 1 : NSIA CI 2025 ────────────────────
        $periodeCi = PeriodeAudit::where('libelle_periode', 'like', '%2025 - Côte d\'Ivoire%')->first();
        $equipeCi  = EquipeCac::where('id_periode', $periodeCi->id_periode)->first();

        $auditCi2025 = Audit::create([
            'id_periode'      => $periodeCi->id_periode,
            'id_filiale'      => $equipeCi->id_filiale,
            'id_equipe_cac'   => $equipeCi->id_equipe_cac,
            'reference_audit' => 'AUD-2025-CI-001',
            'description'     => 'Audit IT annuel - Périmètre infrastructure et applications NSIA Côte d\'Ivoire',
            'statut_audit'    => 'en_preparation',
            'created_by'      => $admin->id,
        ]);

        // Quelques besoins formulés par le CAC
        Besoin::create([
            'id_audit'          => $auditCi2025->id_audit,
            'reference_besoin'  => 'B-001',
            'intitule'          => 'Politique de sécurité des systèmes d\'information',
            'description'       => 'Fournir la dernière version validée de la PSSI, signée par la direction.',
            'statut_besoin'     => 'publie',
            'created_by'        => $cac->id,
            'responsable_it_id' => $itFiliale->id,
            'date_echeance'     => '2025-03-31',
        ]);

        Besoin::create([
            'id_audit'          => $auditCi2025->id_audit,
            'reference_besoin'  => 'B-002',
            'intitule'          => 'Matrice des habilitations applicatives',
            'description'       => 'Liste des utilisateurs et de leurs droits sur les applications critiques (core banking, comptabilité).',
            'statut_besoin'     => 'publie',
            'created_by'        => $cac->id,
            'responsable_it_id' => $itFiliale->id,
            'date_echeance'     => '2025-04-15',
        ]);

        Besoin::create([
            'id_audit'          => $auditCi2025->id_audit,
            'reference_besoin'  => 'B-003',
            'intitule'          => 'Plan de continuité d\'activité (PCA)',
            'description'       => 'Document du PCA + résultats du dernier test de bascule.',
            'statut_besoin'     => 'publie',
            'created_by'        => $cac->id,
            'responsable_it_id' => $itFiliale->id,
            'date_echeance'     => '2025-05-01',
        ]);

        Besoin::create([
            'id_audit'          => $auditCi2025->id_audit,
            'reference_besoin'  => 'B-004',
            'intitule'          => 'Logs d\'accès aux serveurs critiques',
            'description'       => 'Extraction des logs d\'accès SSH/RDP des 12 derniers mois.',
            'statut_besoin'     => 'brouillon',
            'created_by'        => $cac->id,
        ]);

        // ─── Audit 2 : NSIA SN 2025 ────────────────────
        $periodeSn = PeriodeAudit::where('libelle_periode', 'like', '%2025 - Sénégal%')->first();
        $equipeSn  = EquipeCac::where('id_periode', $periodeSn->id_periode)->first();

        $auditSn2025 = Audit::create([
            'id_periode'      => $periodeSn->id_periode,
            'id_filiale'      => $equipeSn->id_filiale,
            'id_equipe_cac'   => $equipeSn->id_equipe_cac,
            'reference_audit' => 'AUD-2025-SN-001',
            'description'     => 'Audit IT annuel NSIA Sénégal',
            'statut_audit'    => 'en_preparation',
            'created_by'      => $admin->id,
        ]);

        Besoin::create([
            'id_audit'         => $auditSn2025->id_audit,
            'reference_besoin' => 'B-001',
            'intitule'         => 'Politique de sécurité des systèmes d\'information',
            'description'      => 'PSSI à jour signée.',
            'statut_besoin'    => 'brouillon',
            'created_by'       => $admin->id,
        ]);

        // ─── Audit 3 : NSIA CI 2024 (clôturé) ──────────
        $periode2024 = PeriodeAudit::where('libelle_periode', 'like', '%2024%')->first();
        $equipe2024  = EquipeCac::where('id_periode', $periode2024->id_periode)->first();

        Audit::create([
            'id_periode'      => $periode2024->id_periode,
            'id_filiale'      => $equipe2024->id_filiale,
            'id_equipe_cac'   => $equipe2024->id_equipe_cac,
            'reference_audit' => 'AUD-2024-CI-001',
            'description'     => 'Audit IT annuel 2024 NSIA Côte d\'Ivoire',
            'statut_audit'    => 'cloture',
            'created_by'      => $admin->id,
            'publie_at'       => '2024-06-01',
            'cloture_at'      => '2024-12-15',
        ]);
    }
}