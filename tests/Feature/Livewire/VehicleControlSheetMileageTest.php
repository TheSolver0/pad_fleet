<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Portal\Vehicles\ControlSheets;
use App\Models\Mission;
use App\Models\VehicleMileageLog;
use App\Models\VehicleControlSheet;
use Livewire\Livewire;
use Tests\Feature\FeatureTestCase;
use Tests\Support\FleetTestData;

class VehicleControlSheetMileageTest extends FeatureTestCase
{
    public function test_linked_deplacement_prefills_sheet_and_return_mileage_is_logged(): void
    {
        $vehicle = FleetTestData::vehicle(null, ['mileage' => 1000]);
        $driver = FleetTestData::driver();
        $trip = Mission::create([
            'vehicle_id' => $vehicle->id, 'driver_id' => $driver->id,
            'demandeur_id' => FleetTestData::demandeur()->id,
            'date_start' => '2026-09-15', 'date_end' => '2026-09-16',
            'destination' => 'Yaoundé', 'raison' => 'Réunion',
            'mission_order_number' => 'OM-42', 'travel_type' => Mission::TYPE_OUT_OF_CITY,
        ]);

        Livewire::test(ControlSheets::class)
            ->call('openCreate')
            ->assertSee('OM-42')
            ->assertSee('LT-001-AA')
            ->assertSee('Paul Chauffeur')
            ->assertSee('Jean Demandeur')
            ->set('mission_id', $trip->id)
            ->assertSet('vehicle_id', $vehicle->id)
            ->assertSet('driver_id', $driver->id)
            ->assertSet('destination', 'Yaoundé')
            ->assertSet('ordre_mission', 'OM-42')
            ->set('km_depart', '1000')->set('km_retour', '1250')
            ->call('saveSheet')
            ->assertHasNoErrors();

        $this->assertSame(1250, $vehicle->fresh()->mileage);
        $this->assertDatabaseHas('vehicle_mileage_logs', [
            'vehicle_id' => $vehicle->id, 'mileage' => 1250,
            'source' => VehicleMileageLog::SOURCE_CONTROL_SHEET,
        ]);
        $sheet = VehicleControlSheet::firstOrFail();
        $this->assertSame(250, $sheet->mileage_difference);
        $this->assertSame($this->user->id, $sheet->created_by);
    }

    public function test_return_mileage_cannot_be_lower_than_departure(): void
    {
        $vehicle = FleetTestData::vehicle(null, ['mileage' => 1000]);
        Livewire::test(ControlSheets::class)
            ->set('vehicle_id', $vehicle->id)->set('date_depart', '2026-09-15')
            ->set('km_depart', '1200')->set('km_retour', '1100')
            ->call('saveSheet')->assertHasErrors(['km_retour']);
    }

    public function test_edit_keeps_the_original_controller_profile(): void
    {
        $vehicle = FleetTestData::vehicle(null, ['mileage' => 1000]);
        $originalController = FleetTestData::user();
        $sheet = VehicleControlSheet::create([
            'vehicle_id' => $vehicle->id,
            'created_by' => $originalController->id,
            'date_depart' => '2026-09-15',
            'km_depart' => 1000,
            'km_retour' => 1050,
        ]);

        Livewire::test(ControlSheets::class)
            ->call('openEdit', $sheet->id)
            ->set('observations_retour', 'RAS')
            ->call('saveSheet')
            ->assertHasNoErrors();

        $this->assertSame($originalController->id, $sheet->fresh()->created_by);
    }
}
