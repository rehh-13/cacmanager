<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rapports_audit', function (Blueprint $table) {
            $table->id('id_rapport');
            $table->foreignId('id_audit')
                ->constrained('audits', 'id_audit')->cascadeOnDelete();

            $table->enum('type_rapport', ['Mi-Parcours', 'final']);
            $table->enum('conclusion', ['conforme', 'non_conforme'])->nullable();
            $table->string('titre');
            $table->longText('contenu');
            $table->text('synthese')->nullable();

            $table->foreignId('generated_by')
                ->constrained('users')->restrictOnDelete();
            $table->timestamp('generated_at');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_audit', 'type_rapport']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapports_audit');
    }
};