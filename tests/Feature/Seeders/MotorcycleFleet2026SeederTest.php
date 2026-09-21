<?php

namespace Tests\Feature\Seeders;

use App\Models\Vehicle;
use Database\Seeders\MotorcycleFleet2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotorcycleFleet2026SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_only_non_red_rows_without_overwriting_or_duplicating(): void
    {
        $this->seed(MotorcycleFleet2026Seeder::class);

        $this->assertSame(44, Vehicle::where('category', Vehicle::CATEGORY_MOTO)->count());
        $this->assertDatabaseMissing('vehicles', ['registration' => 'LTMT406 FD']);
        $this->assertDatabaseMissing('vehicles', ['registration' => '500FZ814136']);
        $this->assertDatabaseHas('vehicles', ['registration' => 'LTMT 405 FD']);
        $this->assertDatabaseHas('vehicles', ['registration' => 'LTMT407 FD']);
        $this->assertDatabaseHas('vehicles', ['registration' => 'LTMT 365 FX']);
        $this->assertDatabaseHas('vehicles', ['registration' => 'LTMT 367 FX']);
        $this->assertDatabaseMissing('vehicles', ['registration' => 'COMCMR22BM1200105/ LTMT 365 FX']);

        $vehicleWithChassis = Vehicle::where('registration', 'LTMT 365 FX')->firstOrFail();
        $this->assertStringContainsString('Châssis: COMCMR22BM1200105', $vehicleWithChassis->notes);
        $this->assertFalse(
            Vehicle::where('category', Vehicle::CATEGORY_MOTO)->get()
                ->contains(fn (Vehicle $item) => mb_strlen($item->registration) > 20)
        );

        $vehicle = Vehicle::with('assignedDriver')->where('registration', 'LTMT 405 FD')->firstOrFail();
        $this->assertSame('BARDE DJIDJI B', $vehicle->assignedDriver?->full_name);
        $this->assertSame(Vehicle::STATUS_AVAILABLE, $vehicle->status);

        $this->seed(MotorcycleFleet2026Seeder::class);
        $this->assertSame(44, Vehicle::where('category', Vehicle::CATEGORY_MOTO)->count());
    }
}
