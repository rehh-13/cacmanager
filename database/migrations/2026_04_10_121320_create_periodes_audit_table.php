<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('periodes_audit', function (Blueprint $table) {
            $table->id('id_periode');
            $table->foreignId('id_pays')
                ->constrained('pays', 'id_pays')->restrictOnDelete();
            $table->string('libelle_periode');
            $table->date('date_debut');
            $table->date('date_fin');
            $table->enum('statut_periode', [
                'preparation',
                'validation_interne',
                'disponible_cac',
                'cloturee',
            ])->default('preparation');
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_pays', 'statut_periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periodes_audit');
    }
};