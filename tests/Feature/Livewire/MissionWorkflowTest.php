<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Portal\Missions\Index as MissionsIndex;
use App\Models\Mission;
use App\Models\Direction;
use App\Models\Vehicle;
use Livewire\Livewire;
use Tests\Feature\FeatureTestCase;
use Tests\Support\FleetTestData;

class MissionWorkflowTest extends FeatureTestCase
{
    public function test_mission_creation_starts_as_pending(): void
    {
        $vehicle = FleetTestData::vehicle();
        $demandeur = FleetTestData::demandeur();

        Livewire::test(MissionsIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('demandeur_id', $demandeur->id)
            ->set('date_start', '2026-06-15')
            ->set('date_end', '2026-06-16')
            ->set('destination', 'Kribi')
            ->set('raison', 'Mission officielle')
            ->set('km_departure', '10000')
            ->set('km_return', '10450')
            ->call('saveMission')
            ->assertHasNoErrors()
            ->assertDispatched('notify')
            ->assertSet('showFormModal', false);

        $mission = Mission::first();
        $this->assertNotNull($mission);
        $this->assertSame(Mission::STATUS_PENDING, $mission->status);
        $this->assertSame('Kribi', $mission->destination);
        $this->assertSame(450, $mission->distance_km);
    }

    public function test_deplacement_keeps_business_type_and_order_number(): void
    {
        $vehicle = FleetTestData::vehicle();
        $demandeur = FleetTestData::demandeur();

        Livewire::test(MissionsIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('demandeur_id', $demandeur->id)
            ->set('date_start', '2026-09-15')
            ->set('date_end', '2026-09-16')
            ->set('travel_type', Mission::TYPE_OUT_OF_CITY)
            ->set('mission_order_number', 'OM-2026-0042')
            ->call('saveMission')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('missions', [
            'travel_type' => Mission::TYPE_OUT_OF_CITY,
            'mission_order_number' => 'OM-2026-0042',
        ]);
    }

    public function test_direction_pad_can_be_created_as_a_trip_requester(): void
    {
        $vehicle = FleetTestData::vehicle();
        $direction = Direction::create(['code' => 'DAG', 'name' => 'Direction des Affaires Générales']);

        Livewire::test(MissionsIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('create_demandeur', true)
            ->set('new_demandeur_type', 'direction')
            ->set('new_demandeur_direction_id', $direction->id)
            ->set('date_start', '2026-09-18')
            ->set('date_end', '2026-09-18')
            ->call('saveMission')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('demandeurs', [
            'name' => 'Direction des Affaires Générales',
            'demandeur_type' => 'direction',
            'direction_id' => $direction->id,
        ]);
    }

    public function test_direction_is_available_directly_without_opening_new_requester_form(): void
    {
        $vehicle = FleetTestData::vehicle();
        $direction = Direction::create(['code' => 'DFC', 'name' => 'Direction des Finances et de la Comptabilité']);

        Livewire::test(MissionsIndex::class)
            ->call('openCreate')
            ->assertSee('Rechercher une personne, direction')
            ->assertSee('Rechercher une immatriculation')
            ->assertSee('Rechercher un chauffeur')
            ->set('vehicle_id', $vehicle->id)
            ->set('requester_selection', 'direction:'.$direction->id)
            ->set('date_start', '2026-09-19')
            ->set('date_end', '2026-09-19')
            ->call('saveMission')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('demandeurs', [
            'demandeur_type' => 'direction',
            'direction_id' => $direction->id,
        ]);
    }

    public function test_mission_approval_workflow(): void
    {
        $vehicle = FleetTestData::vehicle();
        $demandeur = FleetTestData::demandeur();

        Livewire::test(MissionsIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('demandeur_id', $demandeur->id)
            ->set('date_start', '2026-06-20')
            ->set('date_end', '2026-06-21')
            ->set('destination', 'Bertoua')
            ->call('saveMission');

        $mission = Mission::first();
        $this->assertSame(Mission::STATUS_PENDING, $mission->status);

        Livewire::test(MissionsIndex::class)
            ->call('openApproveModal', $mission->id)
            ->set('approve_reject', true)
            ->call('approveOrReject')
            ->assertDispatched('notify');

        $mission->refresh();
        $this->assertSame(Mission::STATUS_PROGRAMMED, $mission->status);
        $this->assertSame($this->user->id, $mission->approved_by);
        $this->assertNotNull($mission->approved_at);

        Livewire::test(MissionsIndex::class)
            ->call('markInProgress', $mission->id)
            ->assertDispatched('notify');

        $mission->refresh();
        $this->assertSame(Mission::STATUS_IN_PROGRESS, $mission->status);
    }

    public function test_mission_completion_updates_distance_and_vehicle_mileage(): void
    {
        $vehicle = FleetTestData::vehicle(null, ['mileage' => 5000]);
        $demandeur = FleetTestData::demandeur();

        Livewire::test(MissionsIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('demandeur_id', $demandeur->id)
            ->set('date_start', '2026-06-25')
            ->set('date_end', '2026-06-26')
            ->set('km_departure', '5000')
            ->set('km_return', '5300')
            ->call('saveMission');

        $mission = Mission::first();

        Livewire::test(MissionsIndex::class)
            ->call('markCompleted', $mission->id)
            ->assertDispatched('notify');

        $mission->refresh();
        $vehicle->refresh();

        $this->assertSame(Mission::STATUS_COMPLETED, $mission->status);
        $this->assertSame(Vehicle::STATUS_AVAILABLE, $vehicle->fresh()->status);
        $this->assertSame(300, $mission->distance_km);
        $this->assertSame(5300, $vehicle->mileage);
    }

    public function test_mission_can_be_rejected(): void
    {
        $vehicle = FleetTestData::vehicle();
        $demandeur = FleetTestData::demandeur();

        Livewire::test(MissionsIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('demandeur_id', $demandeur->id)
            ->set('date_start', '2026-06-28')
            ->set('date_end', '2026-06-29')
            ->call('saveMission');

        $mission = Mission::first();

        Livewire::test(MissionsIndex::class)
            ->call('openApproveModal', $mission->id)
            ->set('approve_reject', false)
            ->call('approveOrReject');

        $mission->refresh();
        $this->assertSame(Mission::STATUS_REJECTED, $mission->status);
    }
}
