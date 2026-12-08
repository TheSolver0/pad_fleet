<?php

namespace App\Http\Controllers;

use App\Exports\MaterialNeedsExport;
use App\Models\MaterialNeed;
use App\Models\VehicleControlSheet;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class MaterialNeedsExportController extends Controller
{
    public function __invoke(string $format)
    {
        $labels = VehicleControlSheet::labels();
        $rows = MaterialNeed::with(['vehicle', 'observations'])->filtered(request()->only(['vehicle', 'equipment', 'status']))
            ->orderBy('vehicle_id')->orderBy('equipment')->get()->map(fn ($need) => [
                $need->vehicle?->registration, $labels[$need->equipment] ?? $need->equipment,
                $need->observed_at->format('d/m/Y'),
                $need->observations->map(fn ($o) => ($o->control_sheet_id ? '#'.$o->control_sheet_id : 'Fiche supprimée').' ('.$o->observed_at->format('d/m/Y').')')->implode(', '),
                $need->satisfied_at ? 'Satisfait' : 'En attente', $need->satisfied_at?->format('d/m/Y H:i'),
            ])->all();

        return $format === 'excel'
            ? Excel::download(new MaterialNeedsExport($rows), 'besoins-materiels.xlsx')
            : Pdf::loadView('pdf.material-needs', ['rows' => $rows, 'headings' => (new MaterialNeedsExport([]))->headings()])->setPaper('a4', 'landscape')->download('besoins-materiels.pdf');
    }
}
