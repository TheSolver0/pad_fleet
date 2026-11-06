<div>
    <p class="section-label">Analyses des déplacements — Statuts, directions, chauffeurs, période</p>

    <div class="activity-card mb-4">
        <div class="activity-card-header">
            <div class="module-toolbar">
                <span class="module-toolbar-title">Filtres</span>
                <div class="module-toolbar-filters">
                    <select class="form-select form-select-sm" style="width: 145px;" wire:model.live="period">
                        <option value="week">Semaine</option>
                        <option value="month">Mois</option>
                        <option value="quarter">Trimestre</option>
                        <option value="semester">Semestre</option>
                        <option value="year">Année</option>
                        <option value="custom">Période personnalisée</option>
                    </select>
                    <input type="date" class="form-control form-control-sm" style="width: 145px;" wire:model.live="start_date">
                    <span class="text-muted small align-self-center">→</span>
                    <input type="date" class="form-control form-control-sm" style="width: 145px;" wire:model.live="end_date">
                    <select class="form-select form-select-sm" style="width: 190px;" wire:model.live="driver_id">
                        <option value="">Tous chauffeurs</option>
                        @foreach($drivers as $d)
                            <option value="{{ $d->id }}">{{ $d->full_name }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" style="width: 190px;" wire:model.live="technician_id">
                        <option value="">Tous techniciens</option>
                        @foreach($technicians as $technician)
                            <option value="{{ $technician->id }}">{{ $technician->full_name }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" style="width: 190px;" wire:model.live="direction_id">
                        <option value="">Toutes directions</option>
                        @foreach($directions as $dir)
                            <option value="{{ $dir->id }}">{{ $dir->name }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" style="width: 170px;" wire:model.live="status">
                        <option value="">Tous statuts</option>
                        @foreach($statusOptions as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" wire:model.live="vehicle_id"><option value="">Tous véhicules</option>@foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}">{{ $vehicle->registration }}</option>@endforeach</select>
                    <select class="form-select form-select-sm" wire:model.live="department_id"><option value="">Tous départements</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>
                    <select class="form-select form-select-sm" wire:model.live="org_service_id"><option value="">Tous services</option>@foreach($orgServices as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select>
                    <select class="form-select form-select-sm" wire:model.live="demandeur_id"><option value="">Tous demandeurs</option>@foreach($demandeurs as $demandeur)<option value="{{ $demandeur->id }}">{{ $demandeur->name }}</option>@endforeach</select>
                    <select class="form-select form-select-sm" wire:model.live="travel_type"><option value="">Ville et hors ville</option>@foreach($travelTypeOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                    <input class="form-control form-control-sm" wire:model.live.debounce.300ms="destination" placeholder="Destination">
                    <input class="form-control form-control-sm" wire:model.live.debounce.300ms="raison" placeholder="Motif">
                </div>
                <div class="module-toolbar-actions">
                    <a class="btn btn-sm btn-outline-success"
                       href="{{ route('reports.missions-analytics.export.excel', compact('start_date', 'end_date', 'driver_id', 'technician_id', 'direction_id', 'status', 'vehicle_id', 'department_id', 'org_service_id', 'demandeur_id', 'travel_type', 'destination', 'raison')) }}">
                        <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                    </a>
                    <a class="btn btn-sm btn-outline-secondary"
                       href="{{ route('reports.missions-analytics.export.pdf', compact('start_date', 'end_date', 'driver_id', 'technician_id', 'direction_id', 'status', 'vehicle_id', 'department_id', 'org_service_id', 'demandeur_id', 'travel_type', 'destination', 'raison')) }}"
                       target="_blank">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                    </a>
                </div>
            </div>
        </div>

        <div class="p-4">
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <div class="kpi-card h-100">
                        <div class="kpi-card-label">Total déplacements</div>
                        <div class="kpi-card-value">{{ $stats['total'] }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="kpi-card h-100">
                        <div class="kpi-card-label">Distance totale (km)</div>
                        <div class="kpi-card-value">{{ format_number($stats['distance'], 0) }}</div>
                        <div class="small text-muted">Sur {{ $stats['period_days'] }} jour(s)</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="kpi-card h-100">
                        <div class="kpi-card-label">Répartition statuts</div>
                        <div class="small mt-2 d-flex flex-wrap gap-2">
                            <span class="badge bg-primary">Programmée: {{ $stats['by_status']['programmed'] }}</span>
                            <span class="badge bg-info">En cours: {{ $stats['by_status']['in_progress'] }}</span>
                            <span class="badge bg-dark">Reportée: {{ $stats['by_status']['postponed'] }}</span>
                            <span class="badge bg-success">Terminée: {{ $stats['by_status']['completed'] }}</span>
                            <span class="badge bg-warning text-dark">En attente: {{ $stats['by_status']['pending'] }}</span>
                            <span class="badge bg-secondary">Refusée: {{ $stats['by_status']['rejected'] }}</span>
                            <span class="badge bg-danger">Annulée: {{ $stats['by_status']['cancelled'] }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-12">
                    <div class="card h-100">
                        <div class="card-header">Véhicules les plus utilisés (déplacements &amp; km parcourus)</div>
                        <div class="card-body" style="height:260px;position:relative">
                            <canvas id="chartTopVehicles" data-top-vehicles='@json($stats['top_vehicles'])'></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-12">
                    <div class="card h-100">
                        <div class="card-header">Véhicules les plus sollicités</div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Véhicule</th><th class="text-end">Voyages</th><th class="text-end">Distance (km)</th><th class="text-end">Fréquence / 30 j</th></tr></thead>
                                <tbody>
                                    @forelse($stats['top_vehicles'] as $row)
                                        <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['missions'] }}</td><td class="text-end">{{ format_number($row['distance'], 0) }}</td><td class="text-end">{{ number_format($row['frequency'], 1, ',', ' ') }}</td></tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted">Aucune donnée.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6"><div class="card h-100"><div class="card-header">Ville / hors ville</div><div class="card-body"><span class="badge bg-primary me-2">En ville: {{ $stats['by_travel_type']['city'] }}</span><span class="badge bg-info">Hors ville: {{ $stats['by_travel_type']['out_of_city'] }}</span></div></div></div>
                <div class="col-md-6"><div class="card h-100"><div class="card-header">Destinations fréquentes</div><table class="table table-sm mb-0">@foreach($stats['top_destinations'] as $row)<tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['missions'] }}</td></tr>@endforeach</table></div></div>
                <div class="col-md-6"><div class="card h-100"><div class="card-header">Demandeurs fréquents</div><table class="table table-sm mb-0">@foreach($stats['top_requesters'] as $row)<tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['missions'] }}</td></tr>@endforeach</table></div></div>
                <div class="col-md-6"><div class="card h-100"><div class="card-header">Motifs fréquents</div><table class="table table-sm mb-0">@foreach($stats['top_reasons'] as $row)<tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['missions'] }}</td></tr>@endforeach</table></div></div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">Top directions (déplacements)</div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Direction</th>
                                        <th class="text-end">Déplacements</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($stats['top_directions'] as $row)
                                        <tr>
                                            <td>{{ $row['name'] }}</td>
                                            <td class="text-end">{{ $row['missions'] }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2" class="text-center text-muted">Aucune donnée.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">Top chauffeurs (déplacements)</div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Chauffeur</th>
                                        <th class="text-end">Déplacements</th>
                                        <th class="text-end">Distance (km)</th>
                                        <th class="text-end">Fréquence / 30 j</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($stats['top_drivers'] as $row)
                                        <tr>
                                            <td>{{ $row['name'] }}</td>
                                            <td class="text-end">{{ $row['missions'] }}</td>
                                            <td class="text-end">{{ format_number($row['distance'], 0) }}</td>
                                            <td class="text-end">{{ number_format($row['frequency'], 1, ',', ' ') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted">Aucune donnée.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="card h-100">
                        <div class="card-header">Top techniciens affectés (rotation)</div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Technicien</th>
                                        <th class="text-end">Déplacements</th>
                                        <th class="text-end">Distance cumulée (km)</th>
                                        <th class="text-end">Fréquence / 30 j</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($stats['top_technicians'] as $row)
                                        <tr>
                                            <td>{{ $row['name'] }}</td>
                                            <td class="text-end">{{ $row['missions'] }}</td>
                                            <td class="text-end">{{ format_number($row['distance'], 0) }}</td>
                                            <td class="text-end">{{ number_format($row['frequency'], 1, ',', ' ') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted">Aucune donnée.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    let chartTopVehicles = null;

    function initChart() {
        const el = document.getElementById('chartTopVehicles');
        if (!el || typeof Chart === 'undefined') return;
        if (chartTopVehicles) { chartTopVehicles.destroy(); chartTopVehicles = null; }
        const topVehicles = JSON.parse(el.dataset.topVehicles || '[]');
        if (!topVehicles.length) return;
        const TOP_VEHICLES = topVehicles;
        chartTopVehicles = new Chart(el, {
            type: 'bar',
            data: {
                labels: topVehicles.map(r => r.name),
                datasets: [
                    { label: 'Déplacements', data: TOP_VEHICLES.map(r => r.missions), backgroundColor: 'rgba(26,84,144,.75)', borderRadius: 4, yAxisID: 'y' },
                    { label: 'Distance (km)', data: TOP_VEHICLES.map(r => r.distance), backgroundColor: 'rgba(0,184,212,.55)', borderRadius: 4, yAxisID: 'y1' },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 9, font: { size: 10 } } } },
                scales: {
                    y:  { beginAtZero: true, position: 'left',  ticks: { font: { size: 10 } } },
                    y1: { beginAtZero: true, position: 'right', ticks: { font: { size: 10 } }, grid: { drawOnChartArea: false } },
                },
            },
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initChart);
    else initChart();
    document.addEventListener('livewire:navigated', initChart);
    document.addEventListener('livewire:updated', initChart);
})();
</script>
