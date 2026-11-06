<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Portal\Reports\VehicleReform;
use App\Models\VehicleReform as ReformRecord;
use Livewire\Livewire;
use Tests\Feature\FeatureTestCase;
use Tests\Support\FleetTestData;

class VehicleReformTest extends FeatureTestCase
{
    public function test_proposed_reform_remains_distinct_from_age_eligibility(): void
    {
        $vehicle = FleetTestData::vehicle(null, ['purchase_date' => '2019-05-10']);
        ReformRecord::create([
            'vehicle_id' => $vehicle->id,
            'status' => 'proposed',
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);

        Livewire::test(VehicleReform::class)
            ->assertSee($vehicle->registration)
            ->assertSee('Réforme proposée');
    }

    public function test_reform_decision_can_be_edited_with_user_traceability(): void
    {
        $this->user = FleetTestData::userWithPermission('planning-missions');
        $this->actingAs($this->user);
        $vehicle = FleetTestData::vehicle(null, ['purchase_date' => '2010-05-10']);

        Livewire::test(VehicleReform::class)
            ->call('editReform', $vehicle->id)
            ->set('reform_status', 'approved')
            ->set('decision_date', '2026-09-21')
            ->set('reason', 'Ancienneté calculée depuis la date d’achat')
            ->call('saveReform')
            ->assertHasNoErrors();

        $record = ReformRecord::where('vehicle_id', $vehicle->id)->firstOrFail();
        $this->assertSame('approved', $record->status);
        $this->assertSame($this->user->id, $record->created_by);
        $this->assertSame($this->user->id, $record->updated_by);
    }
}
