<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('validations', function (Blueprint $table) {
            $table->id('id_validation');
            $table->foreignId('id_evidence')
                ->constrained('evidences', 'id_evidence')->restrictOnDelete();
            $table->foreignId('validated_by')
                ->constrained('users')->restrictOnDelete();
            $table->enum('niveau_validation', ['it', 'cac'])->default('it');
            $table->enum('decision', ['valide', 'refuse']);
            $table->text('commentaire')->nullable();
            $table->timestamp('validated_at');
            $table->timestamps();

            $table->index(['id_evidence', 'decision']);
            $table->index('validated_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('validations');
    }
};