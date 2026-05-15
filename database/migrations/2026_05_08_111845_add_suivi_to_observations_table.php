<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('observations', function (Blueprint $table) {
            $table->enum('statut_suivi', ['ouverte', 'en_cours', 'resolue'])->default('ouverte')->after('description');
            $table->longText('action_corrective')->nullable()->after('statut_suivi');
            $table->date('date_echeance')->nullable()->after('action_corrective');
            $table->foreignId('responsable_id')->nullable()->after('date_echeance')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('date_resolution')->nullable()->after('responsable_id');
        });
    }

    public function down(): void
    {
        Schema::table('observations', function (Blueprint $table) {
            $table->dropForeign(['responsable_id']);
            $table->dropColumn(['statut_suivi', 'action_corrective', 'date_echeance', 'responsable_id', 'date_resolution']);
        });
    }
};
