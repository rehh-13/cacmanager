<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('entreprises_cac', function (Blueprint $table) {
            $table->id('id_entreprise_cac');
            $table->string('raison_sociale')->unique();
            $table->foreignId('pays_siege')->nullable()
                ->constrained('pays', 'id_pays')->nullOnDelete();
            $table->enum('statut', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entreprises_cac');
    }
};