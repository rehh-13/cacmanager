<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('filiales', function (Blueprint $table) {
            $table->id('id_filiale');
            $table->foreignId('id_pays')
                ->constrained('pays', 'id_pays')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('code_filiale')->unique();
            $table->string('nom_filiale');
            $table->enum('statut', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filiales');
    }
};