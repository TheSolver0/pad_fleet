@if($showViewModal && $viewingMission)
<div class="modal show d-block" tabindex="-1" style="background:rgba(0,0,0,.45)">
 <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title">Déplacement #{{ $viewingMission->id }}</h5><button class="btn-close" wire:click="$set('showViewModal', false)"></button></div>
  <div class="modal-body"><div class="row g-3">
   <div class="col-md-4"><strong>Véhicule</strong><div>{{ $viewingMission->vehicle?->registration ?? '—' }}</div></div>
   <div class="col-md-4"><strong>Chauffeur</strong><div>{{ $viewingMission->driver?->full_name ?? '—' }}</div></div>
   <div class="col-md-4"><strong>Demandeur</strong><div>{{ $viewingMission->demandeur?->name ?? '—' }} ({{ $viewingMission->demandeur?->type_label ?? '—' }})</div></div>
   <div class="col-md-4"><strong>Période</strong><div>{{ $viewingMission->date_start?->format('d/m/Y H:i') }} → {{ $viewingMission->date_end?->format('d/m/Y H:i') }}</div></div>
   <div class="col-md-4"><strong>Destination / type</strong><div>{{ $viewingMission->destination ?: '—' }} — {{ $travelTypeOptions[$viewingMission->travel_type] ?? 'En ville' }}</div></div>
   <div class="col-md-4"><strong>N° ordre de mission</strong><div>{{ $viewingMission->mission_order_number ?: '—' }}</div></div>
   <div class="col-md-4"><strong>Motif</strong><div>{{ $viewingMission->raison ?: '—' }}</div></div>
   <div class="col-md-4"><strong>Kilométrage</strong><div>{{ $viewingMission->km_departure ?? '—' }} → {{ $viewingMission->km_return ?? '—' }} ({{ $viewingMission->distance_km ?? '—' }} km)</div></div>
   <div class="col-md-4"><strong>Statut</strong><div>{{ $viewingMission->status_label }}</div></div>
   <div class="col-12"><strong>Documents ({{ $viewingMission->documents->count() }})</strong><ul>@forelse($viewingMission->documents as $document)<li>{{ $document->original_name ?: basename($document->file_path) }} — {{ $document->document_type_label }} <a href="{{ route('deplacements.documents.show', $document) }}" target="_blank" rel="noopener">Consulter</a> <a href="{{ route('deplacements.documents.show', ['document' => $document, 'download' => 1]) }}">Télécharger</a>@if($document->caption) — {{ $document->caption }}@endif</li>@empty<li>Aucun document</li>@endforelse</ul></div>
   @include('livewire.portal.missions.partials.control-photos')
   <div class="col-12"><strong>Historique</strong><div>Créé le {{ $viewingMission->created_at?->format('d/m/Y H:i') }}; mis à jour le {{ $viewingMission->updated_at?->format('d/m/Y H:i') }}; {{ $viewingMission->controlSheets->count() }} fiche(s) de contrôle.</div></div>
  </div></div>
  <div class="modal-footer"><button class="btn btn-secondary" wire:click="$set('showViewModal', false)">Fermer</button></div>
 </div></div>
</div>
@endif
