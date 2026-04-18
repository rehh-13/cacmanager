<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('besoins', function (Blueprint $table) {
            $table->id('id_besoin');
            $table->foreignId('id_audit')
                ->constrained('audits', 'id_audit')->cascadeOnDelete();
            $table->string('reference_besoin')->nullable();
            $table->string('intitule');
            $table->text('description');
            $table->enum('statut_besoin', [
                'brouillon',
                'publie',
                'en_cours',
                'satisfait',
                'non_satisfait',
            ])->default('brouillon');
            $table->boolean('verrouille')->default(false);
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->foreignId('responsable_it_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->date('date_echeance')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_audit', 'statut_besoin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('besoins');
    }
};