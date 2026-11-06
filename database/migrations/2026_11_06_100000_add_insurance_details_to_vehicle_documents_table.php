<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vehicle_documents', function (Blueprint $table): void {
            $table->date('issued_at')->nullable()->after('original_name');
            $table->string('insurance_company')->nullable()->after('issued_at');
            $table->string('policy_number')->nullable()->after('insurance_company');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_documents', function (Blueprint $table): void {
            $table->dropColumn(['issued_at', 'insurance_company', 'policy_number']);
        });
    }
};
