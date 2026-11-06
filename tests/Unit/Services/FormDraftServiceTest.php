<?php

namespace Tests\Unit\Services;

use App\Services\FormDraftService;
use Tests\Support\FleetTestData;
use Tests\Unit\UnitTestCase;

class FormDraftServiceTest extends UnitTestCase
{
    public function test_drafts_are_updated_and_isolated_by_user(): void
    {
        $firstUser = FleetTestData::user();
        $secondUser = FleetTestData::user();
        $service = app(FormDraftService::class);

        $service->save($firstUser, 'vehicle-create', ['registration' => 'LT-001-AA']);
        $service->save($firstUser, 'vehicle-create', ['registration' => 'LT-002-AA']);
        $service->save($secondUser, 'vehicle-create', ['registration' => 'LT-003-AA']);

        $this->assertSame('LT-002-AA', $service->find($firstUser, 'vehicle-create')->payload['registration']);
        $this->assertSame('LT-003-AA', $service->find($secondUser, 'vehicle-create')->payload['registration']);

        $service->forget($firstUser, 'vehicle-create');

        $this->assertNull($service->find($firstUser, 'vehicle-create'));
        $this->assertNotNull($service->find($secondUser, 'vehicle-create'));
    }
}
