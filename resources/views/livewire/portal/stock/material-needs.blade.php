<div>
    <div class="activity-card">
        <div class="activity-card-header"><h4>Besoins matériels des véhicules</h4></div>
        <div class="p-3">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <select class="form-select w-auto" wire:model.live="vehicle" aria-label="Véhicule"><option value="">Tous les véhicules</option>@foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->registration }}</option>@endforeach</select>
                <select class="form-select w-auto" wire:model.live="equipment" aria-label="Matériel"><option value="">Tous les matériels</option>@foreach($equipmentLabels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                <select class="form-select w-auto" wire:model.live="status" aria-label="Statut"><option value="">Tous les statuts</option><option value="open">En attente</option><option value="satisfied">Satisfait</option></select>
                @foreach(['pdf' => 'PDF', 'excel' => 'Excel'] as $format => $label)<a class="btn btn-outline-primary" href="{{ route('stock.material-needs.export', ['format' => $format, 'vehicle' => $vehicle, 'equipment' => $equipment, 'status' => $status]) }}">Exporter {{ $label }}</a>@endforeach
            </div>
            <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Immatriculation</th><th>Matériel manquant</th><th>Constat</th><th>Fiches sources</th><th>Statut</th><th></th></tr></thead><tbody>
            @forelse($needs as $need)
                <tr wire:key="need-{{ $need->id }}"><td>{{ $need->vehicle?->registration }}</td><td>{{ $equipmentLabels[$need->equipment] ?? $need->equipment }}</td><td>{{ $need->observed_at->format('d/m/Y') }}</td><td>@foreach($need->observations as $observation)<div>@if($observation->control_sheet_id)<a target="_blank" href="{{ route('vehicles.control-sheets.pdf', $observation->control_sheet_id) }}">Fiche #{{ $observation->control_sheet_id }}</a>@else Fiche supprimée @endif — {{ $observation->observed_at->format('d/m/Y') }}</div>@endforeach</td><td>{{ $need->satisfied_at ? 'Satisfait le '.$need->satisfied_at->format('d/m/Y H:i') : 'En attente' }}</td><td>@unless($need->satisfied_at)<button class="btn btn-sm btn-success" wire:click="satisfy({{ $need->id }})" wire:loading.attr="disabled">Marquer satisfait</button>@endunless</td></tr>
            @empty<tr><td colspan="6">Aucun besoin matériel.</td></tr>@endforelse
            </tbody></table></div>{{ $needs->links() }}
        </div>
    </div>
</div>
