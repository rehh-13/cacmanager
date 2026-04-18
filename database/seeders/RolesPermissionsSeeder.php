<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cache Spatie
        Artisan::call('permission:cache-reset');

        // ─── Liste exhaustive des permissions ──────────
        $permissions = [
            // Référentiels
            'pays.view', 'pays.manage',
            'filiales.view', 'filiales.manage',
            'entreprises_cac.view', 'entreprises_cac.manage',

            // Utilisateurs & sécurité
            'users.view', 'users.manage',
            'roles.manage',

            // Périodes
            'periodes.view', 'periodes.manage', 'periodes.cloturer',

            // Équipes CAC
            'equipes_cac.view', 'equipes_cac.manage',

            // Audits
            'audits.view', 'audits.manage', 'audits.publier',

            // Besoins
            'besoins.view', 'besoins.create', 'besoins.manage',

            // Évidences
            'evidences.view', 'evidences.upload', 'evidences.manage',

            // Validation
            'evidences.valider', 'evidences.rejeter',

            // Espace CAC
            'cac.consulter', 'observations.create', 'observations.manage',

            // Rapports & recommandations
            'rapports.create', 'rapports.view',
            'recommandations.view', 'recommandations.suivre',

            // Logs
            'logs.view',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // ─── Définition des rôles ──────────────────────

        // 1. Administrateur IT — accès complet
        $admin = Role::firstOrCreate(['name' => 'admin_it', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());

        // 2. Gestionnaire / Coordinateur Audit
        $gestionnaire = Role::firstOrCreate(['name' => 'gestionnaire_audit', 'guard_name' => 'web']);
        $gestionnaire->syncPermissions([
            'pays.view', 'filiales.view', 'entreprises_cac.view',
            'users.view',
            'periodes.view', 'periodes.manage', 'periodes.cloturer',
            'equipes_cac.view', 'equipes_cac.manage',
            'audits.view', 'audits.manage', 'audits.publier',
            'besoins.view',
            'evidences.view',
            'rapports.view',
            'recommandations.view', 'recommandations.suivre',
            'logs.view',
        ]);

        // 3. Auditeur IT / Validateur
        $auditeur = Role::firstOrCreate(['name' => 'auditeur_it', 'guard_name' => 'web']);
        $auditeur->syncPermissions([
            'pays.view', 'filiales.view',
            'periodes.view', 'audits.view',
            'besoins.view',
            'evidences.view', 'evidences.valider', 'evidences.rejeter',
            'rapports.view',
        ]);

        // 4. IT Filiale / Contributeur
        $itFiliale = Role::firstOrCreate(['name' => 'it_filiale', 'guard_name' => 'web']);
        $itFiliale->syncPermissions([
            'filiales.view',
            'periodes.view', 'audits.view',
            'besoins.view',
            'evidences.view', 'evidences.upload',
            'recommandations.view',
        ]);

        // 5. Commissaire aux Comptes (CAC)
        $cac = Role::firstOrCreate(['name' => 'cac', 'guard_name' => 'web']);
        $cac->syncPermissions([
            'audits.view',
            'besoins.view', 'besoins.create',
            'evidences.view',
            'cac.consulter',
            'observations.create', 'observations.manage',
            'rapports.create', 'rapports.view',
        ]);
    }
}