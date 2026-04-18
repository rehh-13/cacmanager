<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('observations', function (Blueprint $table) {
            $table->id('id_observation');
            $table->foreignId('id_audit')
                ->constrained('audits', 'id_audit')->cascadeOnDelete();
            $table->foreignId('id_besoin')->nullable()
                ->constrained('besoins', 'id_besoin')->nullOnDelete();
            $table->foreignId('id_evidence')->nullable()
                ->constrained('evidences', 'id_evidence')->nullOnDelete();

            $table->enum('type_observation', [
                'remarque',
                'recommandation',
                'non_conformite',
            ]);
            $table->enum('niveau_risque', [
                'faible',
                'moyen',
                'eleve',
                'critique',
            ]);
            $table->string('titre');
            $table->text('description');

            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_audit', 'type_observation']);
            $table->index('niveau_risque');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observations');
    }
};