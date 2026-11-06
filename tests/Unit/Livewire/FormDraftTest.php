<?php

namespace Tests\Unit\Livewire;

use App\Livewire\Portal\Vehicles\Index as VehiclesIndex;
use Livewire\Livewire;
use Tests\Support\FleetTestData;
use Tests\Unit\UnitTestCase;

class FormDraftTest extends UnitTestCase
{
    public function test_vehicle_form_is_automatically_saved_and_can_be_resumed(): void
    {
        $user = FleetTestData::user();
        $this->actingAs($user);

        Livewire::test(VehiclesIndex::class)
            ->call('openCreate')
            ->set('registration', 'LT-009-AA');

        Livewire::test(VehiclesIndex::class)
            ->assertSet('showDraftPrompt', true)
            ->call('resumeDraft')
            ->assertSet('showFormModal', true)
            ->assertSet('registration', 'LT-009-AA');
    }
}
