<?php

namespace Tests\Unit\Services;

use App\Models\VehicleDocument;
use App\Services\FleetNotificationService;
use Tests\Support\FleetTestData;
use Tests\Unit\UnitTestCase;

class FleetNotificationServiceTest extends UnitTestCase
{
    public function test_it_persists_a_single_notification_per_event_and_user(): void
    {
        $user = FleetTestData::user(['is_active' => true]);
        $this->actingAs($user);

        $service = app(FleetNotificationService::class);
        $service->notify('vehicle-created-1', 'Nouveau véhicule enregistré : LT-001-AA', route('vehicles.index'));
        $service->notify('vehicle-created-1', 'Nouveau véhicule enregistré : LT-001-AA', route('vehicles.index'));

        $notification = $user->fresh()->notifications()->sole();

        $this->assertSame('vehicle-created-1', $notification->data['event_key']);
        $this->assertNull($notification->read_at);

        $notification->markAsRead();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_vehicle_creation_creates_a_notification_for_the_authenticated_user(): void
    {
        $user = FleetTestData::user(['is_active' => true]);
        $this->actingAs($user);
        [, $model] = FleetTestData::brandAndModel();

        $vehicle = FleetTestData::vehicle($model, ['registration' => 'LT-002-AA']);

        $notification = $user->fresh()->notifications()->sole();

        $this->assertSame('vehicle-created-'.$vehicle->id, $notification->data['event_key']);
        $this->assertSame(route('vehicles.index'), $notification->data['url']);
    }

    public function test_owner_can_mark_a_notification_as_read_from_its_link(): void
    {
        $user = FleetTestData::user(['is_active' => true]);
        $this->actingAs($user);
        app(FleetNotificationService::class)->notify('control-sheet-1', 'Fiche de contrôle enregistrée', route('vehicles.control-sheets'));

        $notification = $user->fresh()->notifications()->sole();
        $response = $this->post(route('notifications.read', $notification));

        $response->assertRedirect(route('vehicles.control-sheets'));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_expiring_vehicle_documents_create_one_dated_notification(): void
    {
        $user = FleetTestData::user(['is_active' => true]);
        $this->actingAs($user);
        [, $model] = FleetTestData::brandAndModel();
        $vehicle = FleetTestData::vehicle($model, ['registration' => 'LT-003-AA']);
        $document = VehicleDocument::create([
            'vehicle_id' => $vehicle->id,
            'type' => VehicleDocument::TYPE_ASSURANCE,
            'file_path' => 'vehicles/test/assurance.pdf',
            'original_name' => 'assurance.pdf',
            'expires_at' => now()->addDays(7),
        ]);

        app(FleetNotificationService::class)->notifyExpiringDocuments();
        app(FleetNotificationService::class)->notifyExpiringDocuments();

        $notifications = $user->fresh()->notifications()
            ->where('data', 'like', '%"event_key":"document-expiry-'.$document->id.'%')
            ->get();

        $this->assertCount(1, $notifications);
        $this->assertSame('warning', $notifications->sole()->data['level']);
    }
}
