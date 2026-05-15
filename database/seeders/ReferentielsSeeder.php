<?php

namespace Database\Seeders;

use App\Models\EntrepriseCac;
use App\Models\Filiale;
use App\Models\Pays;
use Illuminate\Database\Seeder;

class ReferentielsSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Pays ──────────────────────────────────────────
        $civ = Pays::create(['code_iso' => 'CIV', 'libelle' => "Côte d'Ivoire"]);
        $sen = Pays::create(['code_iso' => 'SEN', 'libelle' => 'Sénégal']);
        $ben = Pays::create(['code_iso' => 'BEN', 'libelle' => 'Bénin']);
        $tgo = Pays::create(['code_iso' => 'TGO', 'libelle' => 'Togo']);
        $fra = Pays::create(['code_iso' => 'FRA', 'libelle' => 'France']);

        // ─── Entreprises CAC par pays ──────────────────────
        // Côte d'Ivoire
        EntrepriseCac::create(['raison_sociale' => 'DELOITTE CI',       'pays_siege' => $civ->id_pays]);
        EntrepriseCac::create(['raison_sociale' => 'KPMG CI',           'pays_siege' => $civ->id_pays]);

        // Sénégal
        EntrepriseCac::create(['raison_sociale' => 'ERNST & YOUNG SN',  'pays_siege' => $sen->id_pays]);
        EntrepriseCac::create(['raison_sociale' => 'PWC SN',            'pays_siege' => $sen->id_pays]);

        // Bénin
        EntrepriseCac::create(['raison_sociale' => 'DELOITTE BJ',       'pays_siege' => $ben->id_pays]);
        EntrepriseCac::create(['raison_sociale' => 'KPMG BJ',           'pays_siege' => $ben->id_pays]);

        // Togo
        EntrepriseCac::create(['raison_sociale' => 'ERNST & YOUNG TG',  'pays_siege' => $tgo->id_pays]);
        EntrepriseCac::create(['raison_sociale' => 'PWC TG',            'pays_siege' => $tgo->id_pays]);

        // ─── Filiales ──────────────────────────────────────
        Filiale::create([
            'id_pays'      => $civ->id_pays,
            'code_filiale' => 'NSIA-CI',
            'nom_filiale'  => 'NSIA Assurances Côte d\'Ivoire',
        ]);
        Filiale::create([
            'id_pays'      => $sen->id_pays,
            'code_filiale' => 'NSIA-SN',
            'nom_filiale'  => 'NSIA Assurances Sénégal',
        ]);
        Filiale::create([
            'id_pays'      => $ben->id_pays,
            'code_filiale' => 'NSIA-BJ',
            'nom_filiale'  => 'NSIA Assurances Bénin',
        ]);
        Filiale::create([
            'id_pays'      => $tgo->id_pays,
            'code_filiale' => 'NSIA-TG',
            'nom_filiale'  => 'NSIA Assurances Togo',
        ]);
    }
}