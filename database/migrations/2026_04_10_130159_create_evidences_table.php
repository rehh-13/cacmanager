<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('evidences', function (Blueprint $table) {
            $table->id('id_evidence');
            $table->foreignId('id_besoin')
                ->constrained('besoins', 'id_besoin')->cascadeOnDelete();

            $table->string('titre')->nullable();
            $table->text('commentaire')->nullable();

            // Stockage du fichier
            $table->string('nom_original');           // ex: PSSI_v2.pdf
            $table->string('chemin_stockage');        // ex: evidences/2025/01/abc123.pdf
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('taille_octets');
            $table->string('checksum_sha256', 64);

            // Versioning
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);

            // Workflow
            $table->enum('statut_evidence', [
                'brouillon',
                'soumise',
                'validee',
                'rejetee',
            ])->default('brouillon');

            $table->foreignId('uploaded_by')
                ->constrained('users')->restrictOnDelete();
            $table->timestamp('uploaded_at');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_besoin', 'is_active']);
            $table->index(['id_besoin', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidences');
    }
};