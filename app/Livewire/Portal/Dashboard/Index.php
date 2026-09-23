<?php

namespace App\Livewire\Portal\Dashboard;

use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\InsuranceContractGlobal;
use App\Models\Mission;
use App\Models\Repair;
use App\Models\RepairPart;
use App\Models\Sinistre;
use App\Models\Vehicle;
use App\Models\VehicleSchedule;
use Livewire\Component;

class Index extends Component
{
    public string $tripPeriod = 'month';

    protected $paginationTheme = 'bootstrap';

    public function getMotoKpis(): array
    {
        $total = Vehicle::where('category', Vehicle::CATEGORY_MOTO)->count();
        $available = Vehicle::where('category', Vehicle::CATEGORY_MOTO)->where('status', Vehicle::STATUS_AVAILABLE)->count();
        $inUse = Vehicle::where('category', Vehicle::CATEGORY_MOTO)->where('status', Vehicle::STATUS_IN_USE)->count();
        $repair = Vehicle::where('category', Vehicle::CATEGORY_MOTO)->where('status', Vehicle::STATUS_REPAIR)->count();
        $outOfService = Vehicle::where('category', Vehicle::CATEGORY_MOTO)->where('status', Vehicle::STATUS_OUT_OF_SERVICE)->count();
        $rate = $total > 0 ? round((float) $available / $total * 100, 1) : 0;

        return [
            'total' => $total,
            'available' => $available,
            'in_use' => $inUse,
            'repair' => $repair,
            'out_of_service' => $outOfService,
            'availability_rate' => $rate,
        ];
    }

    public function getKpis(): array
    {
        $base = Vehicle::where('category', '!=', Vehicle::CATEGORY_MOTO);
        $total = (clone $base)->count();
        $available = (clone $base)->where('status', Vehicle::STATUS_AVAILABLE)->count();
        $inUse = (clone $base)->where('status', Vehicle::STATUS_IN_USE)->count();
        $repair = (clone $base)->where('status', Vehicle::STATUS_REPAIR)->count();
        $outOfService = (clone $base)->where('status', Vehicle::STATUS_OUT_OF_SERVICE)->count();

        $repairsOngoing = Repair::whereNull('completed_at')->count();
        $sinistresOpen = Sinistre::whereIn('status', [
            Sinistre::STATUS_DECLARED,
            Sinistre::STATUS_IN_REPAIR,
        ])->count();

        $missionsThisMonth = Mission::count();

        $insurancesExpiring = InsuranceContractGlobal::where('end_date', '>=', now())
            ->where('end_date', '<=', now()->addDays(30))
            ->count();

        $rate = $total > 0 ? round((float) $available / $total * 100, 1) : 0;

        return [
            'total_vehicles' => $total,
            'available' => $available,
            'in_use' => $inUse,
            'repair' => $repair,
            'out_of_service' => $outOfService,
            'repairs_ongoing' => $repairsOngoing,
            'sinistres_open' => $sinistresOpen,
            'missions_this_month' => $missionsThisMonth,
            'insurances_expiring_30' => $insurancesExpiring,
            'availability_rate' => $rate,
        ];
    }

    /**
     * Situation du Parc — vue consolidée véhicules + motos : disponible / en mission /
     * en réparation / hors service, avec le détail par catégorie (exportable, cf. ReportExportController::fleetSituation*).
     */
    public function getFleetSituation(): array
    {
        $vehicles = $this->getKpis();
        $motos = $this->getMotoKpis();

        $rows = [
            [
                'label' => 'Véhicules',
                'available' => $vehicles['available'],
                'in_use' => $vehicles['in_use'],
                'repair' => $vehicles['repair'],
                'out_of_service' => $vehicles['out_of_service'],
                'total' => $vehicles['total_vehicles'],
            ],
            [
                'label' => 'Motos',
                'available' => $motos['available'],
                'in_use' => $motos['in_use'],
                'repair' => $motos['repair'],
                'out_of_service' => $motos['out_of_service'],
                'total' => $motos['total'],
            ],
        ];

        $total = [
            'available' => $vehicles['available'] + $motos['available'],
            'in_use' => $vehicles['in_use'] + $motos['in_use'],
            'repair' => $vehicles['repair'] + $motos['repair'],
            'out_of_service' => $vehicles['out_of_service'] + $motos['out_of_service'],
            'total' => $vehicles['total_vehicles'] + $motos['total'],
        ];

        return ['rows' => $rows, 'total' => $total];
    }

    /** Alerte véhicules ayant déjà dépassé 5 ans d'ancienneté (achat). */
    public function getOldVehiclesAlert(): array
    {
        $query = Vehicle::whereNotNull('purchase_date')
            ->where('purchase_date', '<=', now()->subYears(5));

        return [
            'count' => (clone $query)->count(),
            'vehicles' => (clone $query)->orderBy('purchase_date')->limit(10)->get(['id', 'registration', 'purchase_date']),
        ];
    }

    /** Chauffeurs affectés au garage, avec le garage de leur véhicule actif s'il est connu. */
    public function getGarageDrivers(): \Illuminate\Support\Collection
    {
        return Driver::where('is_garage_driver', true)
            ->with(['activeAssignment.vehicle.garage'])
            ->orderBy('last_name')
            ->get()
            ->map(fn (Driver $d) => [
                'name' => $d->full_name,
                'garage' => $d->activeAssignment?->vehicle?->garage?->name ?? 'Non précisé',
                'is_available' => $d->is_available,
            ])
            ->groupBy('garage');
    }

    public function getVehiclesByStatusChart(): array
    {
        // Aligné sur "Total parc" (getKpis) : les motos ont leur propre section KPI,
        // elles ne doivent pas être comptées ici pour que les deux totaux concordent.
        $data = Vehicle::where('category', '!=', Vehicle::CATEGORY_MOTO)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $order = [
            Vehicle::STATUS_AVAILABLE,
            Vehicle::STATUS_IN_USE,
            Vehicle::STATUS_REPAIR,
            Vehicle::STATUS_OUT_OF_SERVICE,
        ];
        $labels = [
            Vehicle::STATUS_AVAILABLE => 'Disponibles',
            Vehicle::STATUS_IN_USE => 'En mission',
            Vehicle::STATUS_REPAIR => 'En réparation',
            Vehicle::STATUS_OUT_OF_SERVICE => 'Hors service',
        ];
        $colors = [
            Vehicle::STATUS_AVAILABLE => 'rgba(122, 144, 0, 0.85)',
            Vehicle::STATUS_IN_USE => 'rgba(26, 84, 144, 0.85)',
            Vehicle::STATUS_REPAIR => 'rgba(0, 184, 212, 0.85)',
            Vehicle::STATUS_OUT_OF_SERVICE => 'rgba(201, 107, 107, 0.85)',
        ];

        $names = [];
        $values = [];
        $colorList = [];
        foreach ($order as $status) {
            $names[] = $labels[$status];
            $values[] = (int) ($data[$status] ?? 0);
            $colorList[] = $colors[$status];
        }

        return [
            'names' => $names,
            'values' => $values,
            'colors' => $colorList,
        ];
    }

    public function getVehiclesByCategoryChart(): array
    {
        $data = Vehicle::selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        $options = Vehicle::categoryOptions();
        $names = [];
        $values = [];
        $palette = [
            'rgba(26, 84, 144, 0.85)',
            'rgba(0, 184, 212, 0.85)',
            'rgba(122, 144, 0, 0.85)',
            'rgba(184, 212, 0, 0.6)',
            'rgba(100, 120, 160, 0.85)',
            'rgba(60, 140, 180, 0.85)',
            'rgba(201, 107, 107, 0.7)',
            'rgba(140, 140, 140, 0.75)',
        ];

        foreach ($options as $key => $label) {
            $cnt = (int) ($data[$key] ?? 0);
            if ($cnt > 0) {
                $names[] = $label;
                $values[] = $cnt;
            }
        }

        $otherKeys = array_diff(array_keys($data), array_keys($options));
        if (! empty($otherKeys)) {
            $otherCount = 0;
            foreach ($otherKeys as $k) {
                $otherCount += (int) ($data[$k] ?? 0);
            }
            if ($otherCount > 0) {
                $names[] = 'Autre';
                $values[] = $otherCount;
            }
        }

        if (empty($values)) {
            $names = ['Aucune donnée'];
            $values = [1];
        }

        return [
            'names' => $names,
            'values' => $values,
            'colors' => array_slice($palette, 0, count($values)),
        ];
    }

    public function getMissionsTrendChart(): array
    {
        $months = [];
        $values = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $months[] = $date->translatedFormat('M Y');
            $values[] = Mission::whereYear('date_start', $date->year)
                ->whereMonth('date_start', $date->month)
                ->whereIn('status', [Mission::STATUS_APPROVED, Mission::STATUS_COMPLETED])
                ->count();
        }

        return [
            'labels' => $months,
            'values' => $values,
        ];
    }

    public function getSinistresTrendChart(): array
    {
        $months = [];
        $values = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $months[] = $date->translatedFormat('M Y');
            $values[] = Sinistre::whereYear('declared_at', $date->year)
                ->whereMonth('declared_at', $date->month)
                ->count();
        }

        return [
            'labels' => $months,
            'values' => $values,
        ];
    }

    public function getRepairsCostTrendChart(): array
    {
        $months = [];
        $internal = [];
        $external = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $months[] = $date->translatedFormat('M Y');

            $base = Repair::whereYear('completed_at', $date->year)
                ->whereMonth('completed_at', $date->month)
                ->whereNotNull('completed_at');

            $internal[] = round((float) (clone $base)->where('type', Repair::TYPE_INTERNAL)->sum('cost'), 0);
            $external[] = round((float) (clone $base)->where('type', Repair::TYPE_EXTERNAL)->sum('cost'), 0);
        }

        return [
            'labels' => $months,
            'internal' => $internal,
            'external' => $external,
        ];
    }

    public function getRecentActivity(): \Illuminate\Support\Collection
    {
        return AuditLog::with('user')
            ->orderByDesc('created_at')
            ->limit(12)
            ->get()
            ->map(function (AuditLog $log) {
                $desc = $log->description ?? $log->action_label;
                if ($log->auditable_type) {
                    $type = class_basename($log->auditable_type);
                    if ($type === 'Vehicle' && isset($log->new_values['registration'])) {
                        $desc = 'Véhicule '.$log->new_values['registration'].' — '.$log->action_label;
                    } elseif ($type === 'Sinistre') {
                        $desc = 'Sinistre — '.$log->action_label;
                    } elseif ($type === 'Mission') {
                        $desc = 'Mission — '.$log->action_label;
                    }
                }

                return [
                    'description' => $desc,
                    'time_ago' => $log->created_at->diffForHumans(),
                    'action' => $log->action,
                    'created_at' => $log->created_at,
                ];
            });
    }

    public function getInsights(): array
    {
        $list = [];
        $kpis = $this->getKpis();

        if ($kpis['availability_rate'] < 50 && $kpis['total_vehicles'] > 0) {
            $list[] = [
                'type' => 'warning',
                'icon' => 'bi bi-speedometer2',
                'title' => 'Taux de disponibilité faible',
                'text' => "Seulement {$kpis['availability_rate']}% du parc est disponible. Vérifiez les affectations et réparations.",
            ];
        }

        if ($kpis['insurances_expiring_30'] > 0) {
            $list[] = [
                'type' => 'info',
                'icon' => 'bi bi-shield-exclamation',
                'title' => 'Assurances à renouveler',
                'text' => $kpis['insurances_expiring_30'].' contrat(s) expire(nt) dans les 30 prochains jours.',
            ];
        }

        if ($kpis['sinistres_open'] > 0) {
            $list[] = [
                'type' => 'danger',
                'icon' => 'bi bi-exclamation-triangle',
                'title' => 'Sinistres en cours',
                'text' => $kpis['sinistres_open'].' sinistre(s) à traiter ou en réparation.',
            ];
        }

        $oldVehicles = $this->getOldVehiclesAlert();
        if ($oldVehicles['count'] > 0) {
            $list[] = [
                'type' => 'warning',
                'icon' => 'bi bi-hourglass-split',
                'title' => 'Véhicules de plus de 5 ans',
                'text' => $oldVehicles['count'].' véhicule(s) ont dépassé 5 ans d\'ancienneté.',
            ];
        }

        if ($kpis['repairs_ongoing'] > 0) {
            $list[] = [
                'type' => 'warning',
                'icon' => 'bi bi-wrench',
                'title' => 'Réparations en cours',
                'text' => $kpis['repairs_ongoing'].' réparation(s) non clôturée(s).',
            ];
        }

        $hasActiveInsurance = InsuranceContractGlobal::active()->exists();
        if (! $hasActiveInsurance) {
            $list[] = [
                'type' => 'danger',
                'icon' => 'bi bi-shield-x',
                'title' => 'Aucune assurance active',
                'text' => 'Aucun marché d\'assurance en cours de validité. Tous les véhicules sont potentiellement non couverts.',
            ];
        }

        if ($kpis['missions_this_month'] > 0) {
            $list[] = [
                'type' => 'success',
                'icon' => 'bi bi-calendar-check',
                'title' => 'Activité missions',
                'text' => $kpis['missions_this_month'].' mission(s) ce mois-ci.',
            ];
        }

        if (empty($list)) {
            $list[] = [
                'type' => 'success',
                'icon' => 'bi bi-check-circle',
                'title' => 'Tout va bien',
                'text' => 'Aucun point d\'attention majeur. Taux de disponibilité : '.$kpis['availability_rate'].'%.',
            ];
        }

        return $list;
    }

    public function getQuickStats(): array
    {
        $totalMissionsKm = Mission::whereIn('status', [Mission::STATUS_COMPLETED])
            ->whereMonth('date_end', now()->month)
            ->whereYear('date_end', now()->year)
            ->sum('distance_km');

        $totalSchedulesKm = VehicleSchedule::query()
            ->where('status', VehicleSchedule::STATUS_COMPLETED)
            ->whereMonth('end_datetime', now()->month)
            ->whereYear('end_datetime', now()->year)
            ->get(['mileage_start', 'mileage_end'])
            ->sum(fn (VehicleSchedule $schedule) => $schedule->actual_distance ?? 0);

        $baseRepairs = Repair::whereMonth('completed_at', now()->month)
            ->whereYear('completed_at', now()->year)
            ->whereNotNull('completed_at');

        $repairCostInternal = (clone $baseRepairs)->where('type', Repair::TYPE_INTERNAL)->sum('cost');
        $repairCostExternal = (clone $baseRepairs)->where('type', Repair::TYPE_EXTERNAL)->sum('cost');

        return [
            'km_this_month' => (int) $totalMissionsKm + (int) $totalSchedulesKm,
            'repair_cost_this_month' => round((float) $repairCostInternal + (float) $repairCostExternal, 0),
            'repair_cost_internal_this_month' => round((float) $repairCostInternal, 0),
            'repair_cost_external_this_month' => round((float) $repairCostExternal, 0),
        ];
    }

    /** Statistiques par véhicule (missions + km) */
    public function getDriverTripStats(string $period = 'month'): \Illuminate\Support\Collection
    {
        return Mission::query()
            ->whereIn('status', [Mission::STATUS_APPROVED, Mission::STATUS_COMPLETED])
            ->whereNotNull('driver_id')
            ->when($period === 'month', fn ($q) => $q->whereMonth('date_start', now()->month)->whereYear('date_start', now()->year)
            )
            ->when($period === 'quarter', fn ($q) => $q->whereBetween('date_start', [now()->firstOfQuarter(), now()->lastOfQuarter()])
            )
            ->when($period === 'year', fn ($q) => $q->whereYear('date_start', now()->year)
            )
            ->selectRaw('
            driver_id,
            count(*) as missions_count,
            coalesce(sum(distance_km), 0) as total_km,
            coalesce(avg(distance_km), 0) as avg_km,
            avg(TIMESTAMPDIFF(MINUTE, date_start, date_end)) as avg_duration_minutes,
            max(date_start) as last_mission
        ')
            ->groupBy('driver_id')
            ->orderByDesc('missions_count')
            ->limit(10)
            ->get()
            ->map(function ($row) {
                $driver = Driver::find($row->driver_id);

                return [
                    'name' => $driver ? $driver->full_name : '—',
                    'missions_count' => (int) $row->missions_count,
                    'total_km' => (int) $row->total_km,
                    'avg_km' => round((float) $row->avg_km, 1),
                    'avg_duration_min' => $row->avg_duration_minutes ? (int) $row->avg_duration_minutes : null,
                    'last_mission' => $row->last_mission
                        ? \Carbon\Carbon::parse($row->last_mission)->translatedFormat('d M Y')
                        : '—',
                ];
            });
    }

    public function getVehicleTripStats(string $period = 'month'): \Illuminate\Support\Collection
    {
        return Mission::query()
            ->whereIn('status', [Mission::STATUS_APPROVED, Mission::STATUS_COMPLETED])
            ->whereNotNull('vehicle_id')
            ->when($period === 'month', fn ($q) => $q->whereMonth('date_start', now()->month)->whereYear('date_start', now()->year)
            )
            ->when($period === 'quarter', fn ($q) => $q->whereBetween('date_start', [now()->firstOfQuarter(), now()->lastOfQuarter()])
            )
            ->when($period === 'year', fn ($q) => $q->whereYear('date_start', now()->year)
            )
            ->selectRaw('
            vehicle_id,
            count(*) as missions_count,
            coalesce(sum(distance_km), 0) as total_km,
            coalesce(avg(distance_km), 0) as avg_km,
            avg(TIMESTAMPDIFF(MINUTE, date_start, date_end)) as avg_duration_minutes,
            max(date_start) as last_mission
        ')
            ->groupBy('vehicle_id')
            ->orderByDesc('missions_count')
            ->limit(10)
            ->get()
            ->map(function ($row) {
                $vehicle = Vehicle::find($row->vehicle_id);

                return [
                    'name' => $vehicle ? $vehicle->registration : '—',
                    'missions_count' => (int) $row->missions_count,
                    'total_km' => (int) $row->total_km,
                    'avg_km' => round((float) $row->avg_km, 1),
                    'avg_duration_min' => $row->avg_duration_minutes ? (int) $row->avg_duration_minutes : null,
                    'last_mission' => $row->last_mission
                        ? \Carbon\Carbon::parse($row->last_mission)->translatedFormat('d M Y')
                        : '—',
                ];
            });
    }

    /** Réparations en cours et terminées (année) par catégorie de véhicule */
    public function getRepairsByVehicleCategory(): array
    {
        $categories = Vehicle::categoryOptions();

        $ongoing = Repair::join('vehicles', 'repairs.vehicle_id', '=', 'vehicles.id')
            ->whereNull('repairs.completed_at')
            ->selectRaw('vehicles.category, count(*) as total')
            ->groupBy('vehicles.category')
            ->pluck('total', 'category')
            ->toArray();

        $completedYear = Repair::join('vehicles', 'repairs.vehicle_id', '=', 'vehicles.id')
            ->whereNotNull('repairs.completed_at')
            ->whereYear('repairs.completed_at', now()->year)
            ->selectRaw('vehicles.category, count(*) as total')
            ->groupBy('vehicles.category')
            ->pluck('total', 'category')
            ->toArray();

        $costYear = Repair::join('vehicles', 'repairs.vehicle_id', '=', 'vehicles.id')
            ->whereNotNull('repairs.completed_at')
            ->whereYear('repairs.completed_at', now()->year)
            ->selectRaw('vehicles.category, coalesce(sum(repairs.cost), 0) as total_cost')
            ->groupBy('vehicles.category')
            ->pluck('total_cost', 'category')
            ->toArray();

        $rows = [];
        foreach ($categories as $key => $label) {
            $o = (int) ($ongoing[$key] ?? 0);
            $c = (int) ($completedYear[$key] ?? 0);
            $cost = round((float) ($costYear[$key] ?? 0), 0);
            if ($o > 0 || $c > 0) {
                $rows[] = [
                    'category' => $label,
                    'ongoing' => $o,
                    'completed' => $c,
                    'cost' => $cost,
                ];
            }
        }

        // Données pour le graphique
        $palette = [
            'rgba(26, 84, 144, 0.8)',
            'rgba(0, 184, 212, 0.75)',
            'rgba(122, 144, 0, 0.8)',
            'rgba(201, 107, 107, 0.7)',
            'rgba(100, 120, 160, 0.8)',
            'rgba(60, 140, 180, 0.75)',
            'rgba(184, 100, 50, 0.7)',
            'rgba(140, 140, 140, 0.7)',
        ];

        return [
            'rows' => $rows,
            'labels' => array_column($rows, 'category'),
            'ongoing' => array_column($rows, 'ongoing'),
            'completed' => array_column($rows, 'completed'),
            'colors' => array_slice($palette, 0, count($rows)),
        ];
    }

    /** Véhicules actuellement pris en charge par un garage ou un atelier. */
    public function getGarageOverview(): array
    {
        $activeRepairs = Repair::with([
            'vehicle.vehicleModel.brand',
            'garage',
        ])
            ->whereNull('completed_at')
            ->orderByRaw("case when priority = 'urgent' then 0 when priority = 'high' then 1 else 2 end")
            ->orderBy('started_at')
            ->get()
            ->unique('vehicle_id')
            ->values();

        $vehiclesWithRepair = $activeRepairs->pluck('vehicle_id');
        $assignedVehicles = Vehicle::with(['vehicleModel.brand', 'garage'])
            ->where('status', Vehicle::STATUS_REPAIR)
            ->whereNotNull('garage_id')
            ->whereNotIn('id', $vehiclesWithRepair)
            ->get();

        $rows = $activeRepairs->map(fn (Repair $repair) => [
            'registration' => $repair->vehicle?->registration ?? '—',
            'model' => $repair->vehicle?->vehicleModel?->full_name ?? '—',
            'garage' => $repair->garage?->name ?? 'Non renseigné',
            'type' => $repair->type_label,
            'priority' => $repair->priority_label,
            'priority_color' => $repair->priority_color,
            'started_at' => $repair->started_at?->format('d/m/Y') ?? '—',
            'expected_at' => $repair->expected_completed_at?->format('d/m/Y'),
            'is_overdue' => $repair->expected_completed_at?->isPast() ?? false,
            'description' => $repair->description,
        ])->concat($assignedVehicles->map(fn (Vehicle $vehicle) => [
            'registration' => $vehicle->registration,
            'model' => $vehicle->vehicleModel?->full_name ?? '—',
            'garage' => $vehicle->garage?->name ?? 'Non renseigné',
            'type' => $vehicle->garage?->type_label ?? '—',
            'priority' => 'À planifier',
            'priority_color' => 'secondary',
            'started_at' => '—',
            'expected_at' => null,
            'is_overdue' => false,
            'description' => 'Véhicule affecté au garage, sans réparation active enregistrée.',
        ]))->values();

        return [
            'total' => $rows->count(),
            'internal' => $rows->where('type', 'Interne')->count(),
            'external' => $rows->where('type', 'Externe')->count(),
            'overdue' => $rows->where('is_overdue', true)->count(),
            'rows' => $rows->take(12),
        ];
    }

    /** Top 10 pièces les plus consommées sur les réparations */
    public function getPartsConsumptionStats(): \Illuminate\Support\Collection
    {
        return RepairPart::join('articles', 'repair_parts.article_id', '=', 'articles.id')
            ->selectRaw('
                articles.id,
                articles.name,
                articles.unit,
                sum(repair_parts.quantity_used) as total_qty,
                sum(repair_parts.total_price)   as total_cost,
                count(distinct repair_parts.repair_id) as repair_count
            ')
            ->groupBy('articles.id', 'articles.name', 'articles.unit')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'name' => $r->name,
                'unit' => $r->unit ?? 'u.',
                'total_qty' => (int) $r->total_qty,
                'total_cost' => round((float) $r->total_cost, 0),
                'repair_count' => (int) $r->repair_count,
            ]);
    }

    public function render()
    {
        $kpis = $this->getKpis();
        $motoKpis = $this->getMotoKpis();
        $activity = $this->getRecentActivity();
        $insights = $this->getInsights();
        $quickStats = $this->getQuickStats();

        $chartStatus = $this->getVehiclesByStatusChart();
        $chartCategory = $this->getVehiclesByCategoryChart();
        $chartMissions = $this->getMissionsTrendChart();
        $chartSinistres = $this->getSinistresTrendChart();
        $chartRepairs = $this->getRepairsCostTrendChart();
        $driverTripStats = $this->getDriverTripStats($this->tripPeriod);
        $vehicleTripStats = $this->getVehicleTripStats($this->tripPeriod);
        $repairsByCategory = $this->getRepairsByVehicleCategory();
        $partsConsumption = $this->getPartsConsumptionStats();
        $garageOverview = $this->getGarageOverview();
        $fleetSituation = $this->getFleetSituation();
        $garageDrivers = $this->getGarageDrivers();
        $oldVehicles = $this->getOldVehiclesAlert();

        return view('livewire.portal.dashboard.index', [
            'kpis' => $kpis,
            'motoKpis' => $motoKpis,
            'activity' => $activity,
            'insights' => $insights,
            'quickStats' => $quickStats,
            'chartStatus' => $chartStatus,
            'chartCategory' => $chartCategory,
            'chartMissions' => $chartMissions,
            'chartSinistres' => $chartSinistres,
            'chartRepairs' => $chartRepairs,
            'driverTripStats' => $driverTripStats,
            'vehicleTripStats' => $vehicleTripStats,
            'repairsByCategory' => $repairsByCategory,
            'partsConsumption' => $partsConsumption,
            'garageOverview' => $garageOverview,
            'fleetSituation' => $fleetSituation,
            'garageDrivers' => $garageDrivers,
            'oldVehicles' => $oldVehicles,
        ])->layout('layouts.app', ['title' => 'Tableau de bord']);
    }
}
