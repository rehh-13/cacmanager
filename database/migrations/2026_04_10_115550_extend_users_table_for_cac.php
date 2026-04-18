<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // On supprime "name" par défaut et on le remplace par nom + prenom
            $table->dropColumn('name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nom')->after('id');
            $table->string('prenom')->after('nom');
            $table->string('telephone')->nullable()->after('email');
            $table->enum('statut_compte', ['actif', 'suspendu'])
                ->default('actif')->after('telephone');
            $table->enum('type_compte', ['interne', 'externe'])
                ->default('interne')->after('statut_compte');
            $table->foreignId('id_entreprise_cac')->nullable()
                ->after('type_compte')
                ->constrained('entreprises_cac', 'id_entreprise_cac')
                ->nullOnDelete();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_entreprise_cac']);
            $table->dropColumn([
                'nom', 'prenom', 'telephone',
                'statut_compte', 'type_compte', 'id_entreprise_cac',
                'deleted_at',
            ]);
            $table->string('name')->after('id');
        });
    }
};