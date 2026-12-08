<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->string('equipment');
            $table->string('open_key')->nullable()->unique();
            $table->date('observed_at');
            $table->timestamp('satisfied_at')->nullable();
            $table->foreignId('satisfied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('material_need_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_need_id')->constrained()->cascadeOnDelete();
            $table->foreignId('control_sheet_id')->nullable()->constrained('vehicle_control_sheets')->nullOnDelete();
            $table->date('observed_at');
            $table->unique(
                ['material_need_id', 'control_sheet_id'],
                'mno_need_sheet_unique'
            );
        });
        // Existing explicit absences are imported without changing the source sheets.
        \App\Models\VehicleControlSheet::orderBy('id')->chunkById(100, function ($sheets) {
            foreach ($sheets as $sheet) {
                app(\App\Services\MaterialNeedService::class)->record($sheet);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_need_observations');
        Schema::dropIfExists('material_needs');
    }
};
