<?php

namespace Tests\Unit\Models;

use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Carbon\Carbon;
use Tests\Support\FleetTestData;
use Tests\Unit\UnitTestCase;

class VehicleTest extends UnitTestCase
{
    public function test_compute_venal_value_depreciates_linearly(): void
    {
        Carbon::setTestNow('2028-01-01');
        [, $model] = FleetTestData::brandAndModel();

        $vehicle = Vehicle::create([
            'registration' => 'VEN-001-AA',
            'vehicle_model_id' => $model->id,
            'purchase_date' => '2024-01-01',
            'purchase_price' => 8_000_000,
            'mileage' => 0,
            'status' => Vehicle::STATUS_AVAILABLE,
        ]);

        // 4 ans sur 8 => 50% restant
        $this->assertSame(4_000_000.0, $vehicle->computeVenalValue());
    }

    public function test_compute_venal_value_returns_zero_after_depreciation_period(): void
    {
        Carbon::setTestNow('2035-01-01');
        [, $model] = FleetTestData::brandAndModel();

        $vehicle = Vehicle::create([
            'registration' => 'VEN-002-AA',
            'vehicle_model_id' => $model->id,
            'purchase_date' => '2020-01-01',
            'purchase_price' => 5_000_000,
            'mileage' => 0,
            'status' => Vehicle::STATUS_AVAILABLE,
        ]);

        $this->assertSame(0.0, $vehicle->computeVenalValue());
    }

    public function test_assignment_period_label_for_indefinite_assignment(): void
    {
        $person = FleetTestData::person();
        $vehicle = FleetTestData::vehicle(null, [
            'assigned_person_id' => $person->id,
            'assignment_type' => Vehicle::ASSIGNMENT_DOTATION,
            'assignment_start_at' => '2026-01-01',
            'assignment_end_at' => null,
        ]);

        $this->assertStringContainsString('indéfini', strtolower($vehicle->assignment_period_label));
    }

    public function test_automobile_scope_keeps_uncategorized_legacy_vehicles_out_of_motorcycle_lists(): void
    {
        [, $model] = FleetTestData::brandAndModel();
        $car = FleetTestData::vehicle($model, ['registration' => 'CAR-001-AA', 'category' => Vehicle::CATEGORY_LEGER]);
        $legacy = FleetTestData::vehicle($model, ['registration' => 'CAR-002-AA', 'category' => null]);
        $moto = FleetTestData::vehicle($model, ['registration' => 'MOTO-001-AA', 'category' => Vehicle::CATEGORY_MOTO]);

        $this->assertEqualsCanonicalizing([$car->id, $legacy->id], Vehicle::automobiles()->pluck('id')->all());
        $this->assertSame([$moto->id], Vehicle::motorcycles()->pluck('id')->all());
    }

    public function test_current_mileage_comes_from_latest_valid_reading_and_rejects_regression(): void
    {
        $vehicle = FleetTestData::vehicle(null, ['registration' => 'KM-001-AA']);
        $vehicle->logMileage(10_200, 'manual', null, null, Carbon::parse('2026-01-02 08:00:00'));
        $vehicle->logMileage(10_500, 'manual', null, null, Carbon::parse('2026-01-03 08:00:00'));

        $this->assertSame(10_500, $vehicle->fresh()->mileage);

        $this->expectException(\InvalidArgumentException::class);
        $vehicle->fresh()->logMileage(10_400, 'manual', null, null, Carbon::parse('2026-01-04 08:00:00'));
    }

    public function test_reform_eligibility_uses_five_year_purchase_date_threshold(): void
    {
        Carbon::setTestNow('2026-10-30');
        [, $model] = FleetTestData::brandAndModel();
        $eligible = FleetTestData::vehicle($model, ['registration' => 'REF-001-AA', 'purchase_date' => '2021-10-30']);
        $notEligible = FleetTestData::vehicle($model, ['registration' => 'REF-002-AA', 'purchase_date' => '2021-10-31']);

        $this->assertTrue($eligible->shouldBeReformed());
        $this->assertFalse($notEligible->shouldBeReformed());
    }

    public function test_validation_note_document_type_has_a_business_label(): void
    {
        $document = new VehicleDocument(['type' => VehicleDocument::TYPE_VALIDATION_NOTE]);

        $this->assertSame('Note de validation', $document->type_label);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
