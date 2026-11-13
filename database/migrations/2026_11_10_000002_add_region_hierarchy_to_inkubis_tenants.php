<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->string('province_code', 2)->nullable();
            $table->string('city_code', 4)->nullable();
            $table->string('district')->nullable();
            $table->string('district_code', 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->dropColumn(['province_code', 'city_code', 'district', 'district_code']);
        });
    }
};
