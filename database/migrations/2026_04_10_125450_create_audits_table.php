<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audits', function (Blueprint $table) {
            $table->id('id_audit');
            $table->foreignId('id_periode')
                ->constrained('periodes_audit', 'id_periode')->restrictOnDelete();
            $table->foreignId('id_filiale')
                ->constrained('filiales', 'id_filiale')->restrictOnDelete();
            $table->foreignId('id_equipe_cac')
                ->constrained('equipes_cac', 'id_equipe_cac')->restrictOnDelete();
            $table->string('reference_audit')->unique();
            $table->string('type_audit')->default('IT');
            $table->text('description')->nullable();
            $table->enum('statut_audit', [
                'en_preparation',
                'en_validation',
                'publie_cac',
                'approuve',
                'non_conforme',
                'cloture',
            ])->default('en_preparation');
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->timestamp('publie_at')->nullable();
            $table->timestamp('cloture_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // 🔑 1 audit par filiale et par période
            $table->unique(['id_periode', 'id_filiale'], 'uniq_audit_periode_filiale');
            $table->index('statut_audit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audits');
    }
};