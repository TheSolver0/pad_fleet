@foreach($viewingMission->controlSheets as $sheet)
    <div class="col-12"><h6>Photos de contrôle — Fiche #{{ $sheet->id }}</h6>
    @foreach(['before' => 'Photos de départ', 'after' => 'Photos de retour'] as $type => $title)
        <h6>{{ $title }}</h6><div class="d-flex flex-wrap gap-2 mb-3">
        @forelse($sheet->photos->where('type', $type) as $photo)
            <a href="{{ $photo->url }}" target="_blank" rel="noopener"><img src="{{ $photo->url }}" alt="{{ $photo->caption ?: $title }}" class="img-thumbnail" style="width:220px;height:160px;object-fit:contain"></a>
        @empty<p class="text-muted">Aucune photo.</p>@endforelse
        </div>
    @endforeach</div>
@endforeach
