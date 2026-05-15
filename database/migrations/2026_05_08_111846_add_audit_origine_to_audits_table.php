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
        Schema::table('audits', function (Blueprint $table) {
            $table->unsignedBigInteger('id_audit_origine')->nullable()->after('id_equipe_cac');
            $table->foreign('id_audit_origine')->references('id_audit')->on('audits')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->dropForeign(['id_audit_origine']);
            $table->dropColumn('id_audit_origine');
        });
    }
};
