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
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->string('currency_symbol_position')->default('before')->after('currency');
            $table->integer('decimal_precision')->default(2)->after('currency_symbol_position');
            $table->string('number_separator')->default('1.000,00')->after('decimal_precision');
            $table->string('measurement_system')->default('metric')->after('number_separator');
            $table->string('date_format')->default('DD/MM/YYYY')->after('measurement_system');
            $table->string('time_format')->default('24h')->after('date_format');
            $table->string('first_day_of_week')->default('monday')->after('time_format');
            $table->string('phone_country_code')->default('+62')->after('first_day_of_week');
            $table->string('business_model')->nullable()->after('industry');
            $table->json('products_services')->nullable()->after('business_model');
            $table->string('target_market')->nullable()->after('products_services');
            $table->string('fiscal_year_start')->default('january')->after('target_market');
            $table->string('brand_positioning')->nullable()->after('fiscal_year_start');
            $table->json('business_keywords')->nullable()->after('brand_positioning');
            $table->string('service_coverage')->nullable()->after('business_keywords');
            $table->string('parent_company')->nullable()->after('service_coverage');
            $table->json('operating_hours')->nullable()->after('parent_company');
            $table->string('support_email')->nullable()->after('email');
            $table->string('press_email')->nullable()->after('support_email');
            $table->string('hr_email')->nullable()->after('press_email');
            $table->string('whatsapp_number')->nullable()->after('phone');
            $table->string('secondary_phone')->nullable()->after('whatsapp_number');
            $table->string('sla_response_time')->nullable()->after('secondary_phone');
            $table->string('google_maps_url')->nullable()->after('address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'currency_symbol_position', 'decimal_precision', 'number_separator', 'measurement_system',
                'date_format', 'time_format', 'first_day_of_week', 'phone_country_code', 'business_model',
                'products_services', 'target_market', 'fiscal_year_start', 'brand_positioning', 'business_keywords',
                'service_coverage', 'parent_company', 'operating_hours', 'support_email', 'press_email', 'hr_email',
                'whatsapp_number', 'secondary_phone', 'sla_response_time', 'google_maps_url'
            ]);
        });
    }
};
