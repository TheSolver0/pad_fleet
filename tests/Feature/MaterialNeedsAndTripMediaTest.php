<?php

namespace Tests\Feature;

use App\Livewire\Portal\Missions\Index as Missions;
use App\Livewire\Portal\Stock\MaterialNeeds;
use App\Models\MaterialNeed;
use App\Models\Mission;
use App\Models\MissionDocument;
use App\Models\VehicleControlSheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\Support\FleetTestData;

class MaterialNeedsAndTripMediaTest extends FeatureTestCase
{
    private function permit(): void
    {
        Permission::findOrCreate('gestion-stock', 'web');
        $this->user->givePermissionTo('gestion-stock');
    }

    private function sheet(array $outillages = [], array $extra = []): VehicleControlSheet
    {
        return VehicleControlSheet::create($extra + ['vehicle_id' => FleetTestData::vehicle()->id, 'date_depart' => '2026-12-01', 'outillages' => $outillages]);
    }

    public function test_explicit_absences_deduplicate_and_preserve_history_after_regularization(): void
    {
        $this->permit();
        $sheet = $this->sheet(['extincteur' => ['absent_d' => true], 'cales' => ['absent_d' => null]]);
        $next = VehicleControlSheet::create(['vehicle_id' => $sheet->vehicle_id, 'date_depart' => '2026-12-02', 'outillages' => ['extincteur' => ['absent_r' => 1]]]);
        $this->assertSame(1, MaterialNeed::count());
        $need = MaterialNeed::firstOrFail();
        $this->assertCount(2, $need->observations);
        Livewire::test(MaterialNeeds::class)->call('satisfy', $need->id)->assertSee('Aucun besoin matériel');
        $this->assertNotNull($need->fresh()->satisfied_at);
        $this->assertSame($this->user->id, $need->fresh()->satisfied_by);
        $sheet->update(['outillages' => ['extincteur' => ['absent_d' => true, 'absent_r' => true]]]);
        $this->assertSame(1, MaterialNeed::count());
        VehicleControlSheet::create(['vehicle_id' => $sheet->vehicle_id, 'date_depart' => '2026-12-03', 'outillages' => ['extincteur' => ['absent_r' => true]]]);
        $this->assertSame(2, MaterialNeed::count());
        $this->assertCount(2, $need->fresh()->observations);
        Livewire::test(MaterialNeeds::class)->set('status', 'satisfied')->assertSee('Extincteur')->set('equipment', 'cales')->assertSee('Aucun besoin matériel');
    }

    public function test_unfilled_false_and_present_fields_never_create_needs(): void
    {
        $this->sheet(['cales' => ['absent_d' => null, 'absent_r' => false], 'extincteur' => ['present_d' => true], 'cric_barre_rallonge' => ['absent_d' => 'false'], 'unknown' => ['absent_d' => true]]);
        $this->assertSame(0, MaterialNeed::count());
    }

    public function test_migration_imports_only_historical_explicit_absences_without_modifying_sheets(): void
    {
        $sheet = $this->sheet(['extincteur' => ['absent_d' => '1'], 'cales' => ['absent_r' => null]]);
        $original = $sheet->fresh()->getRawOriginal();
        $migration = require database_path('migrations/2026_12_08_130000_create_material_needs_tables.php');
        $migration->down();
        $migration->up();
        $this->assertSame(1, MaterialNeed::count());
        $this->assertSame($original, $sheet->fresh()->getRawOriginal());
        $observation = MaterialNeed::first()->observations()->firstOrFail();
        $this->assertSame($sheet->id, $observation->control_sheet_id);
        $this->assertSame('2026-12-01', $observation->observed_at->toDateString());
    }

    public function test_filters_and_real_pdf_excel_exports_use_the_same_scope(): void
    {
        $this->permit();
        $sheet = $this->sheet(['extincteur' => ['absent_r' => true]], ['date_retour' => '2026-12-04']);
        $this->get(route('stock.material-needs'))->assertOk()->assertSee('Besoins matériels');
        $this->assertSame('2026-12-04', MaterialNeed::first()->observed_at->toDateString());
        Livewire::test(MaterialNeeds::class)->set('vehicle', (string) $sheet->vehicle_id)->assertSee('Extincteur')->set('vehicle', '99999')->assertSee('Aucun besoin matériel');
        foreach (['pdf', 'excel'] as $format) {
            $response = $this->get(route('stock.material-needs.export', ['format' => $format, 'equipment' => 'extincteur', 'vehicle' => $sheet->vehicle_id]));
            $response->assertOk()->assertDownload('besoins-materiels.'.($format === 'pdf' ? 'pdf' : 'xlsx'));
        }
        $this->assertSame(0, MaterialNeed::filtered(['status' => 'satisfied'])->count());
        $this->assertSame(0, MaterialNeed::filtered(['equipment' => 'cales'])->count());
    }

    public function test_stock_permissions_cover_page_action_and_exports(): void
    {
        Permission::findOrCreate('gestion-stock', 'web');
        $sheet = $this->sheet(['cales' => ['absent_d' => true]]);
        $this->get(route('stock.material-needs'))->assertForbidden();
        foreach (['pdf', 'excel'] as $format) {
            $this->get(route('stock.material-needs.export', $format))->assertForbidden();
        }
        $this->permit();
        $component = Livewire::test(MaterialNeeds::class);
        $this->user->revokePermissionTo('gestion-stock');
        $component->call('satisfy', MaterialNeed::first()->id)->assertForbidden();
        $this->assertNull(MaterialNeed::first()->satisfied_at);
    }

    public function test_completed_trip_documents_are_readable_downloadable_and_require_login(): void
    {
        Storage::fake('public');
        $trip = Mission::create(['vehicle_id' => FleetTestData::vehicle()->id, 'demandeur_id' => FleetTestData::demandeur()->id, 'date_start' => '2026-12-01', 'date_end' => '2026-12-02', 'status' => Mission::STATUS_COMPLETED]);
        $document = MissionDocument::storeUpload($trip, UploadedFile::fake()->create('ordre.pdf', 2, 'application/pdf'), 'ordre_mission');
        Livewire::test(Missions::class)->call('openView', $trip->id)->assertSee('ordre.pdf')->assertSee(route('deplacements.documents.show', $document), false);
        $this->get(route('deplacements.documents.show', $document))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('deplacements.documents.show', ['document' => $document, 'download' => 1]))->assertDownload('ordre.pdf');
        Storage::disk('public')->delete($document->file_path);
        $this->get(route('deplacements.documents.show', $document))->assertNotFound();
        auth()->logout();
        $this->get(route('deplacements.documents.show', $document))->assertRedirect(route('login'));
    }

    public function test_control_photos_render_independently_in_trip_and_after_signatures_in_pdf(): void
    {
        Storage::fake('public');
        $trip = Mission::create(['vehicle_id' => FleetTestData::vehicle()->id, 'demandeur_id' => FleetTestData::demandeur()->id, 'date_start' => '2026-12-01', 'date_end' => '2026-12-02']);
        $sheet = VehicleControlSheet::create(['vehicle_id' => $trip->vehicle_id, 'mission_id' => $trip->id, 'date_depart' => '2026-12-01']);
        foreach ([[], ['before'], ['after'], ['before', 'after']] as $types) {
            $sheet->photos()->delete();
            foreach ($types as $type) {
                \App\Models\VehicleControlSheetPhoto::storeUpload($sheet, UploadedFile::fake()->image($type.'.jpg', 900, 1600), $type, $type.' caption');
            }
            $sheet->load('photos');
            $component = Livewire::test(Missions::class)->call('openView', $trip->id);
            $html = view('pdf.vehicle-control-sheet', ['sheet' => $sheet, 'labels' => VehicleControlSheet::labels()])->render();
            foreach (['before', 'after'] as $type) {
                if (in_array($type, $types)) {
                    $component->assertSee($type.' caption');
                    $this->assertStringContainsString($type.' caption', $html);
                    $this->assertGreaterThan(strpos($html, 'sig-outer no-break'), strpos($html, $type.' caption'));
                } else {
                    $component->assertDontSee($type.' caption');
                    $this->assertStringNotContainsString($type.' caption', $html);
                }
            }
            $this->get(route('vehicles.control-sheets.pdf', $sheet->id))->assertOk()->assertHeader('content-type', 'application/pdf');
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.vehicle-control-sheet', ['sheet' => $sheet, 'labels' => VehicleControlSheet::labels()]);
            $pdf->output();
            $this->assertGreaterThanOrEqual(1 + count($types), $pdf->getDomPDF()->getCanvas()->get_page_count());
        }
    }
}
