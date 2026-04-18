<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('utilisateur_filiale', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_filiale')
                ->constrained('filiales', 'id_filiale')->cascadeOnDelete();
            $table->date('date_affectation')->nullable();
            $table->enum('statut', ['actif', 'inactif'])->default('actif');
            $table->timestamps();

            $table->unique(['user_id', 'id_filiale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateur_filiale');
    }
};