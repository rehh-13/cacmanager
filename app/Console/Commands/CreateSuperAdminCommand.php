<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'cac:create-admin
                            {--email= : Email de l\'admin}
                            {--nom= : Nom}
                            {--prenom= : Prénom}
                            {--password= : Mot de passe (sera demandé si non fourni)}';

    protected $description = 'Crée un nouveau super administrateur (rôle admin_it)';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Email de l\'administrateur');
        $nom = $this->option('nom') ?: $this->ask('Nom');
        $prenom = $this->option('prenom') ?: $this->ask('Prénom');
        $password = $this->option('password') ?: $this->secret('Mot de passe (min 8 caractères)');

        // Validation
        $validator = Validator::make([
            'email'    => $email,
            'nom'      => $nom,
            'prenom'   => $prenom,
            'password' => $password,
        ], [
            'email'    => ['required', 'email', 'unique:users,email'],
            'nom'      => ['required', 'string', 'max:100'],
            'prenom'   => ['required', 'string', 'max:100'],
            'password' => ['required', Password::min(8)],
        ]);

        if ($validator->fails()) {
            $this->error('Erreurs de validation :');
            foreach ($validator->errors()->all() as $err) {
                $this->error('  - ' . $err);
            }
            return self::FAILURE;
        }

        // Vérifier que le rôle admin_it existe
        if (! \Spatie\Permission\Models\Role::where('name', 'admin_it')->exists()) {
            $this->error('⚠️ Le rôle "admin_it" n\'existe pas. Lancez d\'abord : php artisan db:seed');
            return self::FAILURE;
        }

        // Création
        $user = User::create([
            'nom'           => $nom,
            'prenom'        => $prenom,
            'email'         => $email,
            'password'      => Hash::make($password),
            'type_compte'   => 'interne',
            'statut_compte' => 'actif',
        ]);

        $user->assignRole('admin_it');

        $this->newLine();
        $this->info('✅ Super administrateur créé avec succès !');
        $this->table(['Champ', 'Valeur'], [
            ['ID',          $user->id],
            ['Email',       $user->email],
            ['Nom complet', $user->full_name],
            ['Rôle',        'admin_it'],
            ['Statut',      'actif'],
        ]);

        return self::SUCCESS;
    }
}