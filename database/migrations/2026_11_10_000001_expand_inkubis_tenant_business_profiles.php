<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->string('brand_name')->nullable();
            $table->unsignedSmallInteger('business_started_year')->nullable();
            $table->string('legal_form', 80)->nullable();
            $table->string('legal_status', 30)->nullable();
            $table->string('nib', 20)->nullable()->index();
            $table->string('tax_id', 32)->nullable();
            $table->json('certifications')->nullable();

            $table->string('product_name')->nullable();
            $table->string('product_market_status', 30)->nullable();
            $table->decimal('production_capacity_value', 15, 2)->nullable();
            $table->string('production_capacity_unit', 60)->nullable();
            $table->text('technology_used')->nullable();
            $table->text('competitive_advantage')->nullable();

            $table->text('target_market')->nullable();
            $table->json('marketing_channels')->nullable();
            $table->string('monthly_revenue_range', 30)->nullable();
            $table->unsignedInteger('employee_count')->nullable();

            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->text('business_goals')->nullable();
            $table->json('incubation_needs')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->dropIndex(['nib']);
            $table->dropColumn([
                'brand_name',
                'business_started_year',
                'legal_form',
                'legal_status',
                'nib',
                'tax_id',
                'certifications',
                'product_name',
                'product_market_status',
                'production_capacity_value',
                'production_capacity_unit',
                'technology_used',
                'competitive_advantage',
                'target_market',
                'marketing_channels',
                'monthly_revenue_range',
                'employee_count',
                'city',
                'province',
                'postal_code',
                'business_goals',
                'incubation_needs',
            ]);
        });
    }
};
