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
        Schema::table('filiales', function (Blueprint $table) {
            $table->enum('type_filiale', ['assurances', 'vie'])->default('assurances')->after('id_pays');
        });
    }

    public function down(): void
    {
        Schema::table('filiales', function (Blueprint $table) {
            $table->dropColumn('type_filiale');
        });
    }
};
