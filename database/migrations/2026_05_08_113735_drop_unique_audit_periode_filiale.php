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
        // MySQL utilise uniq_audit_periode_filiale pour la FK sur id_periode (pas d'index séparé).
        // On crée d'abord un index non-unique sur id_periode avant de supprimer l'unique.
        \DB::statement('ALTER TABLE audits ADD INDEX audits_id_periode_index (id_periode)');
        \DB::statement('ALTER TABLE audits DROP INDEX uniq_audit_periode_filiale');
    }

    public function down(): void
    {
        \DB::statement('ALTER TABLE audits DROP INDEX audits_id_periode_index');
        \DB::statement('ALTER TABLE audits ADD UNIQUE INDEX uniq_audit_periode_filiale (id_periode, id_filiale)');
    }
};
