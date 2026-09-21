<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sinistre_photos', function (Blueprint $table) {
            $table->string('type', 10)->default('before')->after('original_name');
            $table->index(['sinistre_id', 'type']);
        });

        Schema::create('vehicle_reforms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->unique()->constrained('vehicles')->cascadeOnDelete();
            $table->date('decision_date')->nullable();
            $table->string('status', 30)->default('proposed');
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Demande métier : toutes les motos existantes redeviennent disponibles.
        DB::table('vehicles')->where('category', 'moto')->update(['status' => 'available']);

        DB::table('missions')->whereNotNull('km_departure')->whereNotNull('km_return')
            ->whereColumn('km_return', '>=', 'km_departure')
            ->update(['distance_km' => DB::raw('km_return - km_departure')]);

        // Retirer seulement les lignes rouges éventuellement créées par notre import 2026.
        DB::table('vehicles')
            ->where('category', 'moto')
            ->where('notes', 'like', '%Source: situation des engins à deux et trois roues au 27/07/2026%')
            ->where(function ($query) {
                foreach (['02', '10', '11', '16', '21', '33', '36', '41'] as $line) {
                    $query->orWhere('notes', 'like', '%N° ligne du document: '.$line.'%');
                }
            })
            ->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_reforms');
        Schema::table('sinistre_photos', function (Blueprint $table) {
            $table->dropIndex(['sinistre_id', 'type']);
            $table->dropColumn('type');
        });
    }
};
