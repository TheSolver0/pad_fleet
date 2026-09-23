<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Portal\Motorcycles\Index;
use App\Models\Vehicle;
use Livewire\Livewire;
use Tests\Feature\FeatureTestCase;
use Tests\Support\FleetTestData;

class MotorcycleDriverDisplayTest extends FeatureTestCase
{
    public function test_motorcycle_table_uses_the_assigned_driver_as_chauffeur(): void
    {
        $direction = FleetTestData::direction();
        $driver = FleetTestData::driver(['direction_id' => $direction->id]);
        $motorcycle = FleetTestData::vehicle(null, [
            'registration' => 'MOTO-001',
            'category' => Vehicle::CATEGORY_MOTO,
            'assigned_driver_id' => $driver->id,
        ]);

        Livewire::test(Index::class)
            ->assertSee('Chauffeur')
            ->assertSee('Direction')
            ->assertSee($direction->name)
            ->assertSee('Paul Chauffeur')
            ->call('openEdit', $motorcycle->id)
            ->assertSet('assigned_driver_id', $driver->id)
            ->set('assigned_driver_id', $driver->id)
            ->assertSet('assigned_direction_id', $direction->id)
            ->assertDontSee('Assigné à');
    }
}
