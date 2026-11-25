<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_pendaftarans', function (Blueprint $table) {
            $table->string('dokumen_original_name')->nullable()->after('dokumen_pendukungan');
        });
    }

    public function down(): void
    {
        Schema::table('form_pendaftarans', function (Blueprint $table) {
            $table->dropColumn('dokumen_original_name');
        });
    }
};
