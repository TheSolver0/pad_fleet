<?php

namespace App\Services;

use App\Models\MaterialNeed;
use App\Models\Vehicle;
use App\Models\VehicleControlSheet;
use Illuminate\Support\Facades\DB;

class MaterialNeedService
{
    public function record(VehicleControlSheet $sheet): void
    {
        DB::transaction(function () use ($sheet) {
            Vehicle::whereKey($sheet->vehicle_id)->lockForUpdate()->firstOrFail();
            foreach ($sheet->outillages ?? [] as $equipment => $values) {
                if (! array_key_exists($equipment, VehicleControlSheet::defaultStructure()['outillages']) || ! is_array($values)) {
                    continue;
                }
                $explicit = fn ($value) => in_array($value, [true, 1, '1'], true);
                $departure = $explicit($values['absent_d'] ?? null);
                $return = $explicit($values['absent_r'] ?? null);
                if (! $departure && ! $return) {
                    continue;
                }
                $date = ($departure ? $sheet->date_depart : ($sheet->date_retour ?? $sheet->date_depart)) ?? $sheet->created_at;
                // Re-saving a previously recorded sheet must not reopen a satisfied need.
                if (MaterialNeed::where('vehicle_id', $sheet->vehicle_id)->where('equipment', $equipment)
                    ->whereHas('observations', fn ($q) => $q->where('control_sheet_id', $sheet->id))->exists()) {
                    continue;
                }
                $need = MaterialNeed::firstOrCreate(['open_key' => $sheet->vehicle_id.':'.$equipment], [
                    'vehicle_id' => $sheet->vehicle_id, 'equipment' => $equipment, 'observed_at' => $date,
                ]);
                if ($date->lt($need->observed_at)) {
                    $need->update(['observed_at' => $date]);
                }
                $need->observations()->firstOrCreate(['control_sheet_id' => $sheet->id], ['observed_at' => $date]);
            }
        });
    }
}
