<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('equipes_cac', function (Blueprint $table) {
            $table->id('id_equipe_cac');
            $table->foreignId('id_periode')
                ->constrained('periodes_audit', 'id_periode')->restrictOnDelete();
            $table->foreignId('id_filiale')
                ->constrained('filiales', 'id_filiale')->restrictOnDelete();
            $table->foreignId('id_entreprise_cac')
                ->constrained('entreprises_cac', 'id_entreprise_cac')->restrictOnDelete();
            $table->string('libelle');
            $table->enum('statut', ['active', 'close'])->default('active');
            $table->timestamps();

            // 🔑 Règle métier : 1 équipe CAC par filiale et par période
            $table->unique(['id_periode', 'id_filiale'], 'uniq_periode_filiale');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipes_cac');
    }
};