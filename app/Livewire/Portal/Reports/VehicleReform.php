<?php

namespace App\Livewire\Portal\Reports;

use App\Models\Vehicle;
use App\Models\VehicleReform as ReformRecord;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class VehicleReform extends Component
{
    public string $filter = 'all'; // all, eligible, validated_reform, proposed, ok
    public string $vehicle_category = '';
    public string $sort_by = 'reform_urgency'; // reform_urgency, maintenance_cost, cost_ratio
    public bool $showEditModal = false;
    public ?int $reform_vehicle_id = null;
    public string $reform_status = 'proposed';
    public string $decision_date = '';
    public string $reason = '';
    public string $reform_notes = '';

    public function editReform(int $vehicleId): void
    {
        abort_unless(auth()->user()?->can('planning-missions'), 403);
        $record = ReformRecord::where('vehicle_id', $vehicleId)->first();
        $this->reform_vehicle_id = $vehicleId;
        $this->reform_status = $record?->status ?? 'proposed';
        $this->decision_date = $record?->decision_date?->format('Y-m-d') ?? '';
        $this->reason = $record?->reason ?? '';
        $this->reform_notes = $record?->notes ?? '';
        $this->showEditModal = true;
    }

    public function saveReform(): void
    {
        abort_unless(auth()->user()?->can('planning-missions'), 403);
        $this->validate(['reform_vehicle_id' => 'required|exists:vehicles,id', 'reform_status' => 'required|in:proposed,approved,rejected,completed', 'decision_date' => 'nullable|date', 'reason' => 'nullable|string|max:2000', 'reform_notes' => 'nullable|string|max:5000']);
        $record = ReformRecord::firstOrNew(['vehicle_id' => $this->reform_vehicle_id]);
        if (! $record->exists) $record->created_by = auth()->id();
        $record->fill(['status' => $this->reform_status, 'decision_date' => $this->decision_date ?: null, 'reason' => $this->reason ?: null, 'notes' => $this->reform_notes ?: null]);
        $record->updated_by = auth()->id();
        $record->save();
        $this->showEditModal = false;
        $this->dispatch('notify', type: 'success', message: 'Réforme enregistrée avec traçabilité.');
    }

    private function computeAllVehiclesData(): array
    {
        $query = Vehicle::with([
            'vehicleModel.brand',
            'reform.updatedBy:id,name',
            'repairs' => fn ($q) => $q->with(['repairParts', 'expenses']),
        ])->whereNotNull('purchase_date');

        if ($this->vehicle_category !== '') {
            $query->where('category', $this->vehicle_category);
        }

        $now = Carbon::now();
        $data = [];

        foreach ($query->get() as $vehicle) {
            $reformDate = $vehicle->purchase_date->copy()->addYears(Vehicle::REFORM_YEARS);
            $daysToReform = (int) $now->diffInDays($reformDate, false);
            $ageYears = $vehicle->purchase_date->diffInYears($now);

            $totalMaintenance = 0.0;
            foreach ($vehicle->repairs as $repair) {
                $totalMaintenance += (float) ($repair->cost ?? 0);
                $totalMaintenance += $repair->repairParts->sum('total_price');
                $totalMaintenance += $repair->expenses->sum('amount');
            }

            $eligible = $vehicle->shouldBeReformed();
            $validatedReform = $vehicle->reform
                && in_array($vehicle->reform->status, ['approved', 'completed'], true);
            $proposedReform = $vehicle->reform?->status === 'proposed';
            $status = $validatedReform ? 'validated_reform' : ($eligible ? 'eligible' : ($proposedReform ? 'proposed' : 'ok'));

            $venalValue = (float) ($vehicle->venal_value ?? $vehicle->computeVenalValue() ?? 0);
            $purchasePrice = (float) ($vehicle->purchase_price ?? 0);
            $costRatio = $purchasePrice > 0 ? round(($totalMaintenance / $purchasePrice) * 100, 1) : 0.0;
            $economicAlert = $venalValue > 0 && $totalMaintenance > $venalValue;

            $data[] = [
                'vehicle'           => $vehicle,
                'reform_date'       => $reformDate,
                'days_to_reform'    => $daysToReform,
                'age_years'         => $ageYears,
                'status'            => $status,
                'eligible'          => $eligible,
                'validated_reform'  => $validatedReform,
                'total_maintenance' => $totalMaintenance,
                'venal_value'       => $venalValue,
                'purchase_price'    => $purchasePrice,
                'cost_ratio'        => $costRatio,
                'economic_alert'    => $economicAlert,
            ];
        }

        return $data;
    }

    public function getAllVehiclesDataProperty(): array
    {
        return $this->computeAllVehiclesData();
    }

    public function getStatsProperty(): array
    {
        $all = $this->allVehiclesData;

        return [
            'total'            => count($all),
            'eligible'         => count(array_filter($all, fn ($d) => $d['eligible'])),
            'validated_reform' => count(array_filter($all, fn ($d) => $d['validated_reform'])),
            'proposed'         => count(array_filter($all, fn ($d) => $d['status'] === 'proposed')),
            'ok'               => count(array_filter($all, fn ($d) => $d['status'] === 'ok')),
            'economic_alerts'  => count(array_filter($all, fn ($d) => $d['economic_alert'])),
        ];
    }

    public function getVehiclesDataProperty(): array
    {
        $data = $this->allVehiclesData;

        if ($this->filter !== 'all') {
            $data = array_values(array_filter($data, fn ($d) => $d['status'] === $this->filter));
        }

        usort($data, function ($a, $b) {
            return match ($this->sort_by) {
                'maintenance_cost' => $b['total_maintenance'] <=> $a['total_maintenance'],
                'cost_ratio'       => $b['cost_ratio'] <=> $a['cost_ratio'],
                default            => $a['days_to_reform'] <=> $b['days_to_reform'],
            };
        });

        return $data;
    }

    public function render(): View
    {
        return view('livewire.portal.reports.vehicle-reform', [
            'vehiclesData' => $this->vehiclesData,
            'stats'        => $this->stats,
        ]);
    }
}
