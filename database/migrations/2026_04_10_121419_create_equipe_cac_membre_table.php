<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('equipe_cac_membre', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_equipe_cac')
                ->constrained('equipes_cac', 'id_equipe_cac')->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')->cascadeOnDelete();
            $table->enum('role_equipe', ['associe', 'manager', 'senior', 'junior'])
                ->default('junior');
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->boolean('is_lead')->default(false);
            $table->timestamps();

            $table->unique(['id_equipe_cac', 'user_id'], 'uniq_equipe_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipe_cac_membre');
    }
};