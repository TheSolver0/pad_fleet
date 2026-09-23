<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Barryvdh\DomPDF\Facade\Pdf;

class VehiclePdfController extends Controller
{
    public function __invoke(Vehicle $vehicle)
    {
        $vehicle->load(['vehicleModel.brand', 'garage', 'assignedPerson.direction', 'assignedDriver.direction', 'assignedDirection', 'documents', 'photos', 'carteGrises', 'mileageLogs']);

        return Pdf::loadView('pdf.vehicle-sheet', compact('vehicle'))
            ->setPaper('a4', 'portrait')
            ->download('fiche-vehicule-'.$vehicle->registration.'.pdf');
    }
}
