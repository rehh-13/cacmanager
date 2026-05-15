<?php

namespace Database\Seeders;

use App\Models\EntrepriseCac;
use App\Models\EquipeCac;
use App\Models\Filiale;
use App\Models\Pays;
use App\Models\PeriodeAudit;
use App\Models\User;
use Illuminate\Database\Seeder;

class PeriodesEquipesSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@cac-app.test')->first();
        $cac   = User::where('email', 'cac@deloitte.test')->first();

        $civ = Pays::where('code_iso', 'CIV')->first();
        $sen = Pays::where('code_iso', 'SEN')->first();

        $filialeCi = Filiale::where('code_filiale', 'NSIA-CI')->first();
        $filialeSn = Filiale::where('code_filiale', 'NSIA-SN')->first();

        $deloitteCi = EntrepriseCac::where('raison_sociale', 'DELOITTE CI')->first();
        $kpmgCi     = EntrepriseCac::where('raison_sociale', 'KPMG CI')->first();
        $eySn       = EntrepriseCac::where('raison_sociale', 'ERNST & YOUNG SN')->first();

        // ─── Période 2025 — Côte d'Ivoire ──────────────
        $periode2025Ci = PeriodeAudit::create([
            'id_pays'         => $civ->id_pays,
            'libelle_periode' => 'Audit annuel 2025 - Côte d\'Ivoire',
            'date_debut'      => '2025-01-01',
            'date_fin'        => '2025-12-31',
            'statut_periode'  => 'preparation',
            'created_by'      => $admin->id,
        ]);

        $equipeCi2025 = EquipeCac::create([
            'id_periode'        => $periode2025Ci->id_periode,
            'id_filiale'        => $filialeCi->id_filiale,
            'id_entreprise_cac' => $deloitteCi->id_entreprise_cac,
            'libelle'           => 'Équipe DELOITTE CI - NSIA CI - 2025',
            'statut'            => 'active',
        ]);

        // Affecter le CAC à cette équipe en tant que lead
        $equipeCi2025->membres()->attach($cac->id, [
            'role_equipe' => 'manager',
            'date_debut'  => '2025-01-01',
            'is_lead'     => true,
        ]);

        // ─── Période 2025 — Sénégal ────────────────────
        $periode2025Sn = PeriodeAudit::create([
            'id_pays'         => $sen->id_pays,
            'libelle_periode' => 'Audit annuel 2025 - Sénégal',
            'date_debut'      => '2025-01-01',
            'date_fin'        => '2025-12-31',
            'statut_periode'  => 'preparation',
            'created_by'      => $admin->id,
        ]);

        EquipeCac::create([
            'id_periode'        => $periode2025Sn->id_periode,
            'id_filiale'        => $filialeSn->id_filiale,
            'id_entreprise_cac' => $eySn->id_entreprise_cac,
            'libelle'           => 'Équipe ERNST & YOUNG SN - NSIA SN - 2025',
            'statut'            => 'active',
        ]);

        // ─── Période 2024 — Côte d'Ivoire (clôturée) ───
        // Démontre qu'une filiale peut avoir une équipe différente d'une période à l'autre
        $periode2024Ci = PeriodeAudit::create([
            'id_pays'         => $civ->id_pays,
            'libelle_periode' => 'Audit annuel 2024 - Côte d\'Ivoire',
            'date_debut'      => '2024-01-01',
            'date_fin'        => '2024-12-31',
            'statut_periode'  => 'cloturee',
            'created_by'      => $admin->id,
        ]);

        EquipeCac::create([
            'id_periode'        => $periode2024Ci->id_periode,
            'id_filiale'        => $filialeCi->id_filiale,
            'id_entreprise_cac' => $kpmgCi->id_entreprise_cac, // Cabinet différent !
            'libelle'           => 'Équipe KPMG CI - NSIA CI - 2024',
            'statut'            => 'close',
        ]);
    }
}