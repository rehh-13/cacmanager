<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('recommandations', function (Blueprint $table) {
            $table->id('id_recommandation');
            $table->foreignId('id_rapport')
                ->constrained('rapports_audit', 'id_rapport')->cascadeOnDelete();
            $table->foreignId('id_observation')->nullable()
                ->constrained('observations', 'id_observation')->nullOnDelete();

            $table->string('titre');
            $table->text('description');
            $table->enum('niveau_priorite', ['basse', 'moyenne', 'haute', 'critique'])
                ->default('moyenne');
            $table->enum('statut', ['ouverte', 'en_cours', 'appliquee', 'annulee'])
                ->default('ouverte');

            $table->foreignId('responsable_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->date('date_echeance')->nullable();
            $table->timestamp('date_cloture')->nullable();
            $table->text('commentaire_cloture')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['statut', 'niveau_priorite']);
            $table->index('responsable_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommandations');
    }
};