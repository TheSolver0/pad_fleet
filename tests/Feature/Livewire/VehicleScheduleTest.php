<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Portal\Schedules\Index as SchedulesIndex;
use App\Models\Driver;
use App\Models\VehicleSchedule;
use App\Models\Vehicle;
use App\Models\VehicleMileageLog;
use Livewire\Livewire;
use Tests\Feature\FeatureTestCase;
use Tests\Support\FleetTestData;

class VehicleScheduleTest extends FeatureTestCase
{
    public function test_completed_schedule_makes_vehicle_available_immediately(): void
    {
        $vehicle = FleetTestData::vehicle(null, ['status' => Vehicle::STATUS_IN_USE, 'mileage' => 1000]);
        $schedule = VehicleSchedule::create([
            'vehicle_id' => $vehicle->id, 'title' => 'Retour dépôt', 'destination' => 'Douala',
            'start_datetime' => '2026-09-20 08:00:00', 'end_datetime' => '2026-09-20 10:00:00',
            'status' => VehicleSchedule::STATUS_IN_PROGRESS, 'mileage_start' => 1000,
        ]);

        Livewire::test(\App\Livewire\Portal\Schedules\Index::class)
            ->call('openEdit', $schedule->id)
            ->set('status', VehicleSchedule::STATUS_COMPLETED)
            ->set('mileage_end', '1050')
            ->call('saveSchedule')
            ->assertHasNoErrors();

        $this->assertSame(Vehicle::STATUS_AVAILABLE, $vehicle->fresh()->status);
        $this->assertSame(1050, $vehicle->fresh()->mileage);
        $this->assertDatabaseHas('vehicle_mileage_logs', [
            'vehicle_id' => $vehicle->id,
            'mileage' => 1050,
            'source' => VehicleMileageLog::SOURCE_SCHEDULE,
            'source_id' => $schedule->id,
        ]);

        Livewire::test(SchedulesIndex::class)
            ->call('openEdit', $schedule->id)
            ->set('status', VehicleSchedule::STATUS_COMPLETED)
            ->set('mileage_end', '1050')
            ->call('saveSchedule')
            ->assertHasNoErrors();

        $this->assertSame(1, VehicleMileageLog::where('source', VehicleMileageLog::SOURCE_SCHEDULE)
            ->where('source_id', $schedule->id)->count());
    }

    public function test_can_create_vehicle_schedule(): void
    {
        $vehicle = FleetTestData::vehicle();
        $driver = Driver::create([
            'first_name' => 'Jean',
            'last_name' => 'Chauffeur',
            'phone' => '+237622222222',
            'is_available' => true,
        ]);

        Livewire::test(SchedulesIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('driver_id', $driver->id)
            ->set('title', 'Déplacement Yaoundé')
            ->set('destination', 'Yaoundé Centre')
            ->set('departure_location', 'Douala')
            ->set('start_datetime', '2026-06-10T08:00')
            ->set('end_datetime', '2026-06-10T18:00')
            ->set('estimated_distance', '250')
            ->set('purpose', 'transport personnel')
            ->set('status', VehicleSchedule::STATUS_PLANNED)
            ->set('mileage_start', '10000')
            ->set('mileage_end', '10250')
            ->call('saveSchedule')
            ->assertHasNoErrors()
            ->assertDispatched('notify')
            ->assertSet('showFormModal', false);

        $this->assertDatabaseHas('vehicle_schedules', [
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'title' => 'Déplacement Yaoundé',
            'destination' => 'Yaoundé Centre',
            'status' => VehicleSchedule::STATUS_PLANNED,
            'mileage_start' => 10000,
            'mileage_end' => 10250,
        ]);
    }

    public function test_vehicle_schedule_is_listed_after_creation(): void
    {
        $vehicle = FleetTestData::vehicle();

        Livewire::test(SchedulesIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('title', 'Trajet test')
            ->set('destination', 'Bafoussam')
            ->set('start_datetime', '2026-07-01T07:00')
            ->set('end_datetime', '2026-07-01T19:00')
            ->call('saveSchedule');

        $schedule = VehicleSchedule::where('title', 'Trajet test')->first();
        $this->assertNotNull($schedule);

        Livewire::test(SchedulesIndex::class)
            ->set('search', 'Trajet test')
            ->assertSee('Trajet test')
            ->assertSee($vehicle->registration);
    }
}
