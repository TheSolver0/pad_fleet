<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->string('travel_type', 20)->default('city')->after('city_id');
            $table->string('mission_order_number', 100)->nullable()->after('travel_type');
            $table->index(['travel_type', 'date_start']);
        });

        Schema::table('demandeurs', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('direction_id')->constrained('departments')->nullOnDelete();
            $table->foreignId('org_service_id')->nullable()->after('department_id')->constrained('org_services')->nullOnDelete();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->after('vehicle_model_id')->constrained('brands')->nullOnDelete();
            $table->foreignId('assigned_driver_id')->nullable()->after('assigned_person_id')->constrained('drivers')->nullOnDelete();
            $table->foreignId('assigned_direction_id')->nullable()->after('assigned_driver_id')->constrained('directions')->nullOnDelete();
            $table->foreignId('assigned_department_id')->nullable()->after('assigned_direction_id')->constrained('departments')->nullOnDelete();
            $table->foreignId('assigned_org_service_id')->nullable()->after('assigned_department_id')->constrained('org_services')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_org_service_id');
            $table->dropConstrainedForeignId('assigned_department_id');
            $table->dropConstrainedForeignId('assigned_direction_id');
            $table->dropConstrainedForeignId('assigned_driver_id');
            $table->dropConstrainedForeignId('brand_id');
        });
        Schema::table('demandeurs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('org_service_id');
            $table->dropConstrainedForeignId('department_id');
        });
        Schema::table('missions', function (Blueprint $table) {
            $table->dropIndex(['travel_type', 'date_start']);
            $table->dropColumn(['travel_type', 'mission_order_number']);
        });
    }
};
