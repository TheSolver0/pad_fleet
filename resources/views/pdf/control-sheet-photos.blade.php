@foreach(['before' => 'Photos de départ', 'after' => 'Photos de retour'] as $type => $title)
    @foreach($sheet->photos->where('type', $type) as $photo)
        <div style="page-break-before:always;text-align:center;page-break-inside:avoid">
            <h2>{{ $title }} — Fiche #{{ $sheet->id }}</h2>
            @if(\Illuminate\Support\Facades\Storage::disk('public')->exists($photo->file_path))
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->path($photo->file_path) }}" style="max-width:480pt;max-height:580pt" alt="{{ $title }}">
            @else<p>Image indisponible : {{ $photo->original_filename }}</p>@endif
            @if($photo->caption)<p>{{ $photo->caption }}</p>@endif
        </div>
    @endforeach
@endforeach
