<?php

namespace App\Livewire\Portal\Missions;

use App\Models\Direction;
use App\Models\Driver;
use App\Models\Mission;
use App\Models\Mechanic;
use App\Models\VehicleSchedule;
use App\Models\Vehicle;
use App\Models\Department;
use App\Models\OrgService;
use App\Models\Demandeur;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Analytics extends Component
{
    public string $start_date = '';
    public string $end_date = '';
    public string $period = 'month';
    public ?int $driver_id = null;
    public ?int $technician_id = null;
    public ?int $direction_id = null;
    public string $status = '';
    public ?int $vehicle_id = null;
    public ?int $department_id = null;
    public ?int $org_service_id = null;
    public ?int $demandeur_id = null;
    public string $destination = '';
    public string $raison = '';
    public string $travel_type = '';

    public function mount(): void
    {
        $this->applyPeriod();
    }

    public function updatedPeriod(): void
    {
        $this->applyPeriod();
    }

    public function updatedStartDate(): void
    {
        $this->period = 'custom';
    }

    public function updatedEndDate(): void
    {
        $this->period = 'custom';
    }

    private function applyPeriod(): void
    {
        if ($this->period === 'custom') {
            return;
        }

        $now = now();
        [$start, $end] = match ($this->period) {
            'week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'quarter' => [$now->copy()->firstOfQuarter(), $now->copy()->lastOfQuarter()],
            'semester' => $now->month <= 6
                ? [$now->copy()->startOfYear(), $now->copy()->startOfYear()->addMonths(5)->endOfMonth()]
                : [$now->copy()->startOfYear()->addMonths(6), $now->copy()->endOfYear()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };

        $this->start_date = $start->toDateString();
        $this->end_date = $end->toDateString();
    }

    public function getStatsProperty(): array
    {
        $start = Carbon::parse($this->start_date)->startOfDay();
        $end = Carbon::parse($this->end_date)->endOfDay();
        $periodDays = max(1, $start->diffInDays($end) + 1);

        $query = Mission::query()
            ->whereBetween('date_start', [$start, $end])
            ->with(['driver', 'vehicle', 'demandeur.direction', 'demandeur.department', 'demandeur.orgService', 'technicians']);

        if ($this->driver_id) {
            $query->where('driver_id', $this->driver_id);
        }
        if ($this->technician_id) {
            $query->whereHas('technicians', fn ($q) => $q->whereKey($this->technician_id));
        }
        if ($this->direction_id) {
            $query->whereHas('demandeur', fn ($q) => $q->where('direction_id', $this->direction_id));
        }
        if ($this->vehicle_id) $query->where('vehicle_id', $this->vehicle_id);
        if ($this->department_id) $query->whereHas('demandeur', fn ($q) => $q->where('department_id', $this->department_id));
        if ($this->org_service_id) $query->whereHas('demandeur', fn ($q) => $q->where('org_service_id', $this->org_service_id));
        if ($this->demandeur_id) $query->where('demandeur_id', $this->demandeur_id);
        if ($this->destination !== '') $query->where('destination', 'like', '%'.$this->destination.'%');
        if ($this->raison !== '') $query->where('raison', 'like', '%'.$this->raison.'%');
        if ($this->travel_type !== '') $query->where('travel_type', $this->travel_type);
        if ($this->status !== '') {
            if ($this->status === Mission::STATUS_PROGRAMMED) {
                $query->whereIn('status', [Mission::STATUS_PROGRAMMED, Mission::STATUS_APPROVED]);
            } else {
                $query->where('status', $this->status);
            }
        }

        $missions = $query->get();
        $scheduleQuery = VehicleSchedule::query()->whereBetween('start_datetime', [$start, $end]);
        if ($this->driver_id) $scheduleQuery->where('driver_id', $this->driver_id);
        if ($this->vehicle_id) $scheduleQuery->where('vehicle_id', $this->vehicle_id);
        if ($this->destination !== '') $scheduleQuery->where('destination', 'like', '%'.$this->destination.'%');
        if ($this->status !== '') {
            $scheduleStatus = match ($this->status) {
                Mission::STATUS_PROGRAMMED, Mission::STATUS_APPROVED => VehicleSchedule::STATUS_PLANNED,
                Mission::STATUS_IN_PROGRESS => VehicleSchedule::STATUS_IN_PROGRESS,
                Mission::STATUS_COMPLETED => VehicleSchedule::STATUS_COMPLETED,
                Mission::STATUS_CANCELLED => VehicleSchedule::STATUS_CANCELLED,
                default => null,
            };
            $scheduleStatus ? $scheduleQuery->where('status', $scheduleStatus) : $scheduleQuery->whereRaw('1 = 0');
        }
        if ($this->technician_id || $this->direction_id || $this->department_id || $this->org_service_id || $this->demandeur_id || $this->raison !== '' || $this->travel_type !== '') {
            $scheduleQuery->whereRaw('1 = 0');
        }
        $schedules = $scheduleQuery->get();

        $countByStatus = [
            'programmed' => $missions->whereIn('status', [Mission::STATUS_PROGRAMMED, Mission::STATUS_APPROVED])->count() + $schedules->where('status', VehicleSchedule::STATUS_PLANNED)->count(),
            'in_progress' => $missions->where('status', Mission::STATUS_IN_PROGRESS)->count() + $schedules->where('status', VehicleSchedule::STATUS_IN_PROGRESS)->count(),
            'postponed' => $missions->where('status', Mission::STATUS_POSTPONED)->count(),
            'completed' => $missions->where('status', Mission::STATUS_COMPLETED)->count() + $schedules->where('status', VehicleSchedule::STATUS_COMPLETED)->count(),
            'pending' => $missions->where('status', Mission::STATUS_PENDING)->count(),
            'rejected' => $missions->where('status', Mission::STATUS_REJECTED)->count(),
            'cancelled' => $missions->where('status', Mission::STATUS_CANCELLED)->count() + $schedules->where('status', VehicleSchedule::STATUS_CANCELLED)->count(),
        ];

        $topDrivers = $missions
            ->groupBy('driver_id')
            ->map(function ($items) use ($periodDays) {
                $driver = $items->first()?->driver;
                return [
                    'name' => $driver ? $driver->full_name : 'Non affecté',
                    'missions' => $items->count(),
                    'distance' => (int) $items->where('status', Mission::STATUS_COMPLETED)->sum('distance_km'),
                    'frequency' => round($items->count() / $periodDays * 30, 1),
                ];
            })
            ->sortByDesc('missions')
            ->take(5)
            ->values();

        $topDirections = $missions
            ->groupBy(fn ($m) => $m->demandeur?->direction?->name ?? 'Non renseignée')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'missions' => $items->count(),
            ])
            ->sortByDesc('missions')
            ->take(5)
            ->values();

        $topVehicles = $missions
            ->groupBy('vehicle_id')
            ->map(function ($items) use ($periodDays) {
                $vehicle = $items->first()?->vehicle;
                return [
                    'name' => $vehicle ? $vehicle->registration : 'Non affecté',
                    'missions' => $items->count(),
                    'distance' => (int) $items->where('status', Mission::STATUS_COMPLETED)->sum('distance_km'),
                    'frequency' => round($items->count() / $periodDays * 30, 1),
                ];
            })
            ->sortByDesc('missions')
            ->take(8)
            ->values();

        $rank = fn (string $key, callable $label) => $missions->groupBy($key)->map(fn ($items) => [
            'name' => $label($items->first()), 'missions' => $items->count(),
        ])->sortByDesc('missions')->take(8)->values();
        $topDepartments = $rank('demandeur.department_id', fn ($m) => $m->demandeur?->department?->name ?? 'Non renseigné');
        $topServices = $rank('demandeur.org_service_id', fn ($m) => $m->demandeur?->orgService?->name ?? 'Non renseigné');
        $topRequesters = $rank('demandeur_id', fn ($m) => $m->demandeur?->name ?? 'Non renseigné');
        $topDestinations = $rank('destination', fn ($m) => $m->destination ?: 'Non renseignée');
        $topReasons = $rank('raison', fn ($m) => $m->raison ?: 'Non renseigné');
        $byTravelType = [
            'city' => $missions->where('travel_type', Mission::TYPE_CITY)->count(),
            'out_of_city' => $missions->where('travel_type', Mission::TYPE_OUT_OF_CITY)->count(),
        ];
        $trend = $missions->groupBy(fn ($m) => $m->date_start->format('Y-m'))->map->count()->sortKeys()
            ->map(fn ($count, $period) => ['period' => $period, 'count' => $count])->values();

        $topTechnicians = $missions
            ->flatMap(function ($mission) {
                return $mission->technicians->map(function ($tech) use ($mission) {
                    return [
                        'id' => $tech->id,
                        'name' => trim(($tech->last_name ?? '') . ' ' . ($tech->first_name ?? '')),
                        'distance' => $mission->status === Mission::STATUS_COMPLETED ? (int) ($mission->distance_km ?? 0) : 0,
                    ];
                });
            })
            ->groupBy('id')
            ->map(fn ($items) => [
                'name' => $items->first()['name'] ?: 'Technicien',
                'missions' => $items->count(),
                'distance' => (int) $items->sum('distance'),
                'frequency' => round($items->count() / $periodDays * 30, 1),
            ])
            ->sortByDesc('missions')
            ->take(5)
            ->values();

        return [
            'total' => $missions->count() + $schedules->count(),
            'distance' => (int) $missions->where('status', Mission::STATUS_COMPLETED)->sum('distance_km') + (int) $schedules->where('status', VehicleSchedule::STATUS_COMPLETED)->sum(fn (VehicleSchedule $schedule) => $schedule->actual_distance ?? 0),
            'period_days' => $periodDays,
            'by_status' => $countByStatus,
            'top_drivers' => $topDrivers,
            'top_vehicles' => $topVehicles,
            'top_directions' => $topDirections,
            'top_technicians' => $topTechnicians,
            'top_departments' => $topDepartments,
            'top_services' => $topServices,
            'top_requesters' => $topRequesters,
            'top_destinations' => $topDestinations,
            'top_reasons' => $topReasons,
            'by_travel_type' => $byTravelType,
            'trend' => $trend,
        ];
    }

    public function render(): View
    {
        return view('livewire.portal.missions.analytics', [
            'stats' => $this->stats,
            'drivers' => Driver::orderBy('last_name')->get(['id', 'first_name', 'last_name']),
            'technicians' => Mechanic::where('is_active', true)->orderBy('last_name')->get(['id', 'first_name', 'last_name']),
            'directions' => Direction::orderBy('name')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'orgServices' => OrgService::orderBy('name')->get(['id', 'name']),
            'vehicles' => Vehicle::orderBy('registration')->get(['id', 'registration']),
            'demandeurs' => Demandeur::orderBy('name')->get(['id', 'name']),
            'travelTypeOptions' => Mission::travelTypeOptions(),
            'statusOptions' => Mission::statusOptions(),
        ])->layout('layouts.app', ['title' => 'Analyses déplacements']);
    }
}
