<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Portal\Sinistres\Index;
use App\Models\Sinistre;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\FeatureTestCase;
use Tests\Support\FleetTestData;

class SinistrePhotoGalleryTest extends FeatureTestCase
{
    public function test_multiple_before_and_after_photos_are_categorized(): void
    {
        Storage::fake('public');
        $sinistre = Sinistre::create(['vehicle_id' => FleetTestData::vehicle()->id, 'declared_at' => now(), 'description' => 'Test', 'status' => Sinistre::STATUS_DECLARED]);

        Livewire::test(Index::class)
            ->call('openPhotoModal', $sinistre->id)
            ->set('before_photos', [UploadedFile::fake()->image('avant-1.jpg'), UploadedFile::fake()->image('avant-2.jpg')])
            ->set('after_photos', [UploadedFile::fake()->image('apres.jpg')])
            ->call('uploadPhotos')
            ->assertHasNoErrors();

        $this->assertSame(2, $sinistre->photos()->where('type', 'before')->count());
        $this->assertSame(1, $sinistre->photos()->where('type', 'after')->count());
    }
}
