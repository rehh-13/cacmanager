<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nom' => 'Admin',
            'prenom' => 'Super',
            'email' => 'admin@cac-app.test',
            'password' => Hash::make('password'),
            'type_compte' => 'interne',
            'statut_compte' => 'actif',
            'email_verified_at' => now(),
        ])->assignRole('admin_it');
    }
}