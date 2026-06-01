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
        Schema::table('users', function (Blueprint $table) {
            // Champs chiffrés → text pour accommoder les valeurs AES-256 encodées base64
            $table->text('telephone')->nullable()->change();
            $table->text('microsoft_id')->nullable()->change();

            // Hash SHA-256 du microsoft_id pour les recherches par WHERE
            $table->string('microsoft_id_hash', 64)->nullable()->unique()->after('microsoft_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telephone')->nullable()->change();
            $table->string('microsoft_id')->nullable()->change();
            $table->dropColumn('microsoft_id_hash');
        });
    }
};
