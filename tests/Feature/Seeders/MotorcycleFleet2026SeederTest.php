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

        $vehicle = Vehicle::with('assignedDriver')->where('registration', 'LTMT 405 FD')->firstOrFail();
        $this->assertSame('BARDE DJIDJI B', $vehicle->assignedDriver?->full_name);

        $this->seed(MotorcycleFleet2026Seeder::class);
        $this->assertSame(44, Vehicle::where('category', Vehicle::CATEGORY_MOTO)->count());
    }
}
