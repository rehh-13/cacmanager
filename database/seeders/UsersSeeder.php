<?php

namespace Database\Seeders;

use App\Models\EntrepriseCac;
use App\Models\Filiale;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin IT (accès global)
        $admin = User::create([
            'nom'           => 'ADMIN',
            'prenom'        => 'Super',
            'email'         => 'admin@cac-app.test',
            'password'      => Hash::make('password'),
            'type_compte'   => 'interne',
            'statut_compte' => 'actif',
        ]);
        $admin->assignRole('admin_it');

        // 2. Gestionnaire Audit
        $gestionnaire = User::create([
            'nom'           => 'KOUAME',
            'prenom'        => 'Marie',
            'email'         => 'gestionnaire@cac-app.test',
            'password'      => Hash::make('password'),
            'type_compte'   => 'interne',
        ]);
        $gestionnaire->assignRole('gestionnaire_audit');

        // 3. Auditeur IT
        $auditeur = User::create([
            'nom'           => 'DIALLO',
            'prenom'        => 'Amadou',
            'email'         => 'auditeur@cac-app.test',
            'password'      => Hash::make('password'),
            'type_compte'   => 'interne',
        ]);
        $auditeur->assignRole('auditeur_it');

        // 4. IT Filiale (périmètre = NSIA-CI)
        $itFiliale = User::create([
            'nom'           => 'YAO',
            'prenom'        => 'Jean',
            'email'         => 'it.ci@cac-app.test',
            'password'      => Hash::make('password'),
            'type_compte'   => 'interne',
        ]);
        $itFiliale->assignRole('it_filiale');
        $filialeCi = Filiale::where('code_filiale', 'NSIA-CI')->first();
        if ($filialeCi) {
            $itFiliale->filiales()->attach($filialeCi->id_filiale, [
                'date_affectation' => now(),
                'statut' => 'actif',
            ]);
        }

        // 5. CAC externe (Deloitte)
        $deloitte = EntrepriseCac::where('raison_sociale', 'DELOITTE')->first();
        $cac = User::create([
            'nom'               => 'MARTIN',
            'prenom'            => 'Sophie',
            'email'             => 'cac@deloitte.test',
            'password'          => Hash::make('password'),
            'type_compte'       => 'externe',
            'id_entreprise_cac' => $deloitte?->id_entreprise_cac,
        ]);
        $cac->assignRole('cac');
    }
}