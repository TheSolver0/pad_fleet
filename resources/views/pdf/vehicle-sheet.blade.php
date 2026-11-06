<!doctype html><html lang="fr"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#263238}h1{font-size:20px;color:#1a5490;margin:0 0 14px}.grid{width:100%;border-collapse:collapse}.grid td,.grid th{border:1px solid #d8dee6;padding:7px;text-align:left}.photos{margin-top:12px}.photo{display:inline-block;width:30%;margin:1%;vertical-align:top}.photo img{width:100%;height:115px;object-fit:cover}.muted{color:#64748b}.section{margin-top:16px;font-size:14px;color:#1a5490}
</style></head><body>
@include('pdf.partials.header')
<h1>Fiche véhicule — {{ $vehicle->registration }}</h1>
@php
    $insurance = $vehicle->documents->where('type', \App\Models\VehicleDocument::TYPE_ASSURANCE)->sortByDesc('expires_at')->first();
    $carteGrise = $vehicle->carteGrises->first();
@endphp
<table class="grid"><tr><th>Marque / modèle</th><td>{{ $vehicle->vehicleModel?->full_name ?? '—' }}</td><th>Catégorie</th><td>{{ $vehicle->category_label ?? '—' }}</td></tr>
<tr><th>Date d’achat</th><td>{{ $vehicle->purchase_date?->format('d/m/Y') ?? '—' }}</td><th>Prix d’achat</th><td>{{ $vehicle->purchase_price ? number_format($vehicle->purchase_price,0,',',' ').' F' : '—' }}</td></tr>
<tr><th>Kilométrage</th><td>{{ number_format($vehicle->mileage) }} km</td><th>Statut</th><td>{{ $vehicle->status_label }}</td></tr>
<tr><th>Chauffeur / utilisateur</th><td>{{ $vehicle->assignedDriver?->full_name ?? $vehicle->assignedPerson?->name ?? '—' }}</td><th>Direction</th><td>{{ $vehicle->assignedDirection?->name ?? $vehicle->assignedDriver?->direction?->name ?? $vehicle->assignedPerson?->direction?->name ?? '—' }}</td></tr>
<tr><th>Date d'expiration</th><td>{{ $vehicle->carteGrises->first()?->expires_at?->format('d/m/Y') ?? $vehicle->documents->whereNotNull('expires_at')->sortByDesc('expires_at')->first()?->expires_at?->format('d/m/Y') ?? '—' }}</td><th>Garage</th><td>{{ $vehicle->garage?->name ?? '—' }}</td></tr></table>
<div class="section">Informations administratives et assurance</div>
<table class="grid"><tr><th>Carte grise / ID</th><td>{{ $carteGrise?->reference_number ?? '—' }}</td><th>Délivrée le</th><td>{{ $carteGrise?->issued_at?->format('d/m/Y') ?? '—' }}</td><th>Expire le</th><td>{{ $carteGrise?->expires_at?->format('d/m/Y') ?? '—' }}</td></tr>
<tr><th>Compagnie</th><td>{{ $insurance?->insurance_company ?? '—' }}</td><th>Police</th><td>{{ $insurance?->policy_number ?? '—' }}</td><th>Validité</th><td>{{ $insurance?->issued_at?->format('d/m/Y') ?? '—' }} au {{ $insurance?->expires_at?->format('d/m/Y') ?? '—' }}</td></tr></table>
<div class="section">Photos</div><div class="photos">@forelse($vehicle->photos as $photo)<div class="photo"><img src="{{ public_path('storage/'.$photo->file_path) }}"><div>{{ $photo->caption }}</div></div>@empty<span class="muted">Aucune photo.</span>@endforelse</div>
@if($carteGrise?->file_path && in_array(strtolower(pathinfo($carteGrise->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp']))
<div class="section">Image de carte grise</div><div class="photo"><img src="{{ public_path('storage/'.$carteGrise->file_path) }}"><div>{{ $carteGrise->original_name }}</div></div>
@endif
<div class="section">Documents</div><table class="grid"><tr><th>Type</th><th>Fichier</th><th>Expiration</th></tr>@forelse($vehicle->documents as $doc)<tr><td>{{ $doc->type ?? '—' }}</td><td>{{ $doc->original_name ?? '—' }}</td><td>{{ $doc->expires_at?->format('d/m/Y') ?? '—' }}</td></tr>@empty<tr><td colspan="3">Aucun document.</td></tr>@endforelse</table>
</body></html>
