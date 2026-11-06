<div>
    <p class="section-label">Fiche de contrôle véhicule — Avant et après déplacement</p>

    @if($showDraftPrompt)
        <div class="alert alert-info d-flex align-items-center justify-content-between">
            <span>Un brouillon de fiche de contrôle a été retrouvé. Les photos et signatures ne sont pas conservées.</span>
            <span class="d-flex gap-2"><button type="button" class="btn btn-sm btn-primary" wire:click="resumeDraft">Reprendre</button><button type="button" class="btn btn-sm btn-outline-secondary" wire:click="discardDraft">Supprimer</button></span>
        </div>
    @endif

    <div class="activity-card mb-4">
        <div class="activity-card-header">
            <div class="module-toolbar">
                <span class="module-toolbar-title">Fiches de contrôle</span>
                <div class="module-toolbar-filters">
                    <input type="text" class="form-control form-control-sm" style="width:200px"
                        placeholder="Immatriculation..." wire:model.live.debounce.300ms="search">
                </div>
                <div class="module-toolbar-actions">
                    <button type="button" class="btn btn-sm btn-primary" wire:click="openCreate">
                        <i class="bi bi-plus-lg me-1"></i>Nouvelle fiche
                    </button>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Véhicule</th>
                        <th>Chauffeur</th>
                        <th>N° OM</th>
                        <th>Lieu de départ</th>
                        <th>Destination</th>
                        <th>Départ</th>
                        <th>Retour</th>
                        <th class="text-center">KM</th>
                        <th>Contrôlé par</th>
                        <th class="text-center">Photos</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sheets as $s)
                    <tr>
                        <td class="fw-semibold">{{ $s->vehicle?->registration ?? '—' }}</td>
                        <td>{{ $s->driver ? $s->driver->full_name : '—' }}</td>
                        <td><small class="text-muted">{{ $s->ordre_mission ?? '—' }}</small></td>
                        <td>{{ $s->lieu ?? '—' }}</td>
                        <td>{{ $s->destination ?? ($s->mission?->destination ?? '—') }}</td>
                        <td>{{ $s->date_depart?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $s->date_retour?->format('d/m/Y') ?? '—' }}</td>
                        <td class="text-center small">
                            {{ $s->km_depart ?? '—' }} → {{ $s->km_retour ?? '—' }}
                            @if($s->mileage_difference !== null)<br><span class="text-muted">Δ {{ $s->mileage_difference }} km</span>@endif
                        </td>
                        <td class="small">{{ $s->createdBy?->name ?? $s->createdBy?->email ?? '—' }}</td>
                        <td class="text-center">
                            @if($s->photos_count > 0)
                                <span class="badge bg-info">{{ $s->photos_count }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary" wire:click="openView({{ $s->id }})" title="Voir la fiche">
                                <i class="bi bi-eye"></i>
                            </button>
                            <a href="{{ route('vehicles.control-sheets.pdf', $s->id) }}" target="_blank"
                               class="btn btn-sm btn-outline-danger" title="Télécharger PDF">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </a>
                            <button class="btn btn-sm btn-outline-secondary" wire:click="openPhotoModal({{ $s->id }})" title="Photos avant/après">
                                <i class="bi bi-camera"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-warning" wire:click="openEdit({{ $s->id }})" title="Modifier">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" wire:click="confirmDelete({{ $s->id }})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="11" class="text-center text-muted py-4">Aucune fiche de contrôle.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sheets->hasPages())
            <div class="p-3 border-top">{{ $sheets->links() }}</div>
        @endif
    </div>

    {{-- ── MODAL FORMULAIRE FICHE ── --}}
    @if($showFormModal)
    <div class="modal show d-block" tabindex="-1" style="background:rgba(0,0,0,0.45);">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content" style="overflow-y: scroll;">
                <div class="modal-header" style="background:rgba(26,84,144,.08)">
                    <h5 class="modal-title"><i class="bi bi-clipboard-check me-2"></i>
                        {{ $editingId ? 'Modifier la fiche de contrôle' : 'Nouvelle fiche de contrôle' }}
                    </h5>
                    <button type="button" class="btn-close" wire:click="$set('showFormModal', false)"></button>
                </div>
                <form x-data="sigPads()" x-init="init()" @submit.prevent>
                    <div class="modal-body">
                        @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                        @endif

                        {{-- En-tête --}}
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Véhicule <span class="text-danger">*</span></label>
                                <select class="form-select @error('vehicle_id') is-invalid @enderror" wire:model.live="vehicle_id">
                                    <option value="">—</option>
                                    @foreach($vehicles as $v)
                                    <option value="{{ $v->id }}">{{ $v->registration }}</option>
                                    @endforeach
                                </select>
                                @error('vehicle_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Chauffeur</label>
                                <div wire:ignore x-data="searchSelect({
                                        options: [@foreach($drivers as $d){value:'{{ $d->id }}', label:@js($d->last_name.' '.$d->first_name)},@endforeach],
                                        selected: @entangle('driver_id'),
                                        wireName: 'driver_id',
                                    })">
                                    @include('livewire.portal.vehicles.partials.search-select', ['placeholder' => 'Rechercher un chauffeur…'])
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Déplacement lié (optionnel)</label>
                                <div wire:ignore x-data="searchSelect({
                                        options: [@foreach($missions as $m){value:'{{ $m->id }}', label:@js(($m->mission_order_number ? 'N° '.$m->mission_order_number.' · ' : '').($m->vehicle?->registration ?? 'Véhicule non défini').' · '.($m->driver?->full_name ?? 'Sans chauffeur').' · '.($m->demandeur?->name ?? 'Sans demandeur').' · '.($m->destination ?: 'Destination non renseignée').' · '.$m->date_start?->format('d/m/Y'))},@endforeach],
                                        selected: @entangle('mission_id'),
                                        wireName: 'mission_id',
                                    })">
                                    @include('livewire.portal.vehicles.partials.search-select', ['placeholder' => 'Rechercher un déplacement…'])
                                </div>
                                @if($selectedMission)
                                    <div class="alert alert-info py-2 px-3 mt-2 mb-0 small">
                                        <div class="fw-semibold">Déplacement sélectionné #{{ $selectedMission->id }}</div>
                                        <div>{{ $selectedMission->vehicle?->registration ?? 'Véhicule non défini' }} · {{ $selectedMission->driver?->full_name ?? 'Sans chauffeur' }} · {{ $selectedMission->demandeur?->name ?? 'Sans demandeur' }}</div>
                                        <div>{{ $selectedMission->date_start?->format('d/m/Y') }} → {{ $selectedMission->date_end?->format('d/m/Y') }} · {{ $selectedMission->destination ?: 'Destination non renseignée' }}</div>
                                        @if($selectedMission->raison)<div>Motif : {{ $selectedMission->raison }}</div>@endif
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">N° Ordre de Mission</label>
                                <input type="text" class="form-control" wire:model.live.debounce.400ms="ordre_mission" placeholder="ex: 325">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Lieu de départ</label>
                                <input type="text" class="form-control" wire:model.live.debounce.400ms="lieu" placeholder="ex: Yaoundé">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Destination</label>
                                <input type="text" class="form-control" wire:model.live.debounce.400ms="destination" placeholder="ex: Kribi">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Date départ <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('date_depart') is-invalid @enderror" wire:model.live="date_depart">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Date retour</label>
                                <input type="date" class="form-control" wire:model.live="date_retour">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">KM départ</label>
                                <input type="number" min="0" class="form-control" wire:model.live.debounce.400ms="km_depart">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">KM retour</label>
                                <input type="number" min="0" class="form-control" wire:model.live.debounce.400ms="km_retour">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Différence KM</label>
                                <input type="text" class="form-control bg-light" readonly
                                    value="{{ is_numeric($km_depart) && is_numeric($km_retour) ? number_format((int) $km_retour - (int) $km_depart, 0, ',', ' ') . ' km' : '—' }}">
                            </div>
                        </div>

                        @php
                            $checkSections = [
                                ['key' => 'docs_administratifs', 'title' => 'Dossier Administratif', 'icon' => 'bi-folder2-open', 'type' => 'docs'],
                                ['key' => 'controle_exterieur',  'title' => 'Contrôle Extérieur du Véhicule', 'icon' => 'bi-car-front', 'type' => 'check4'],
                                ['key' => 'compartiment_moteur','title' => 'Compartiment Moteur', 'icon' => 'bi-gear', 'type' => 'check4'],
                                ['key' => 'controle_fonctionnalites','title' => 'Contrôle des Fonctionnalités', 'icon' => 'bi-lightning', 'type' => 'check4'],
                                ['key' => 'outillages', 'title' => 'Outillages / Accessoires', 'icon' => 'bi-tools', 'type' => 'outillage'],
                            ];
                        @endphp

                        @foreach($checkSections as $section)
                        @php $sKey = $section['key']; $data = $this->$sKey; @endphp
                        <div class="card mb-3 border">
                            <div class="card-header py-2 fw-bold" style="background:rgba(26,84,144,.07)">
                                <i class="bi {{ $section['icon'] }} me-2"></i>{{ $section['title'] }}
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="text-center" style="font-size:.78rem;background:#f8f9fa">
                                        <tr>
                                            <th style="width:35%" class="text-start">Élément</th>
                                            @if($section['type'] === 'docs')
                                                <th colspan="2">Présent</th>
                                                <th colspan="2">Non présent</th>
                                            @elseif($section['type'] === 'outillage')
                                                <th colspan="2">Présent</th>
                                                <th colspan="2">Absent</th>
                                            @else
                                                <th colspan="2">Correct</th>
                                                <th colspan="2">Défaut</th>
                                            @endif
                                        </tr>
                                        <tr style="font-size:.72rem">
                                            <th></th>
                                            <th style="width:8%">D</th><th style="width:8%">R</th>
                                            <th style="width:8%">D</th><th style="width:8%">R</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($data as $itemKey => $vals)
                                        <tr>
                                            <td style="font-size:.82rem">{{ $labels[$itemKey] ?? $itemKey }}</td>
                                            @if($section['type'] === 'docs')
                                                <td class="text-center"><input type="checkbox" class="form-check-input" @if(($vals['depart'] ?? null) === 'ok') checked @endif wire:click="toggleCheck('{{ $sKey }}', '{{ $itemKey }}', 'depart', 'ok')"></td>
                                                <td class="text-center"><input type="checkbox" class="form-check-input" @if(($vals['retour'] ?? null) === 'ok') checked @endif wire:click="toggleCheck('{{ $sKey }}', '{{ $itemKey }}', 'retour', 'ok')"></td>
                                                <td class="text-center"><input type="checkbox" class="form-check-input" @if(($vals['depart'] ?? null) === 'absent') checked @endif wire:click="toggleCheck('{{ $sKey }}', '{{ $itemKey }}', 'depart', 'absent')"></td>
                                                <td class="text-center"><input type="checkbox" class="form-check-input" @if(($vals['retour'] ?? null) === 'absent') checked @endif wire:click="toggleCheck('{{ $sKey }}', '{{ $itemKey }}', 'retour', 'absent')"></td>
                                            @else
                                                @php $k1 = $section['type'] === 'outillage' ? 'present_d' : 'correct_d'; $k2 = $section['type'] === 'outillage' ? 'present_r' : 'correct_r'; $k3 = $section['type'] === 'outillage' ? 'absent_d' : 'defaut_d'; $k4 = $section['type'] === 'outillage' ? 'absent_r' : 'defaut_r'; @endphp
                                                <td class="text-center"><input type="checkbox" class="form-check-input" @if($vals[$k1] ?? false) checked @endif wire:click="toggleCheck('{{ $sKey }}', '{{ $itemKey }}', '{{ $k1 }}')"></td>
                                                <td class="text-center"><input type="checkbox" class="form-check-input" @if($vals[$k2] ?? false) checked @endif wire:click="toggleCheck('{{ $sKey }}', '{{ $itemKey }}', '{{ $k2 }}')"></td>
                                                <td class="text-center"><input type="checkbox" class="form-check-input" @if($vals[$k3] ?? false) checked @endif wire:click="toggleCheck('{{ $sKey }}', '{{ $itemKey }}', '{{ $k3 }}')"></td>
                                                <td class="text-center"><input type="checkbox" class="form-check-input" @if($vals[$k4] ?? false) checked @endif wire:click="toggleCheck('{{ $sKey }}', '{{ $itemKey }}', '{{ $k4 }}')"></td>
                                            @endif
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endforeach

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Observations départ</label>
                                <textarea class="form-control" rows="2" wire:model.live.debounce.400ms="observations_depart"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Observations retour</label>
                                <textarea class="form-control" rows="2" wire:model.live.debounce.400ms="observations_retour"></textarea>
                            </div>
                        </div>

                        {{-- Signatures numériques --}}
                        <div class="mt-4">
                            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-pen me-1"></i>Signatures</h6>
                            <div class="row g-3">
                                {{-- Chauffeur Départ --}}
                                <div class="col-md-4">
                                    <div class="card border">
                                        <div class="card-header py-2 text-center fw-semibold small" style="background:rgba(26,84,144,.08)">
                                            CHAUFFEUR — DÉPART
                                        </div>
                                        <div class="card-body p-2">
                                            @if($signature_depart_path)
                                                <div class="text-center mb-2">
                                                    <img src="{{ asset('storage/' . $signature_depart_path) }}" style="max-height:55px;max-width:100%" alt="">
                                                    <div class="small text-muted">Signature actuelle</div>
                                                </div>
                                            @endif
                                            <canvas id="sig-depart" style="width:100%;height:100px;display:block;touch-action:none;cursor:crosshair;border:1px dashed #adb5bd;border-radius:4px;background:#fff;"></canvas>
                                            <div class="mt-1 d-flex justify-content-between align-items-center">
                                                <small class="text-muted">Signer dans le cadre</small>
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-0" @click="clearPad('depart')">
                                                    <i class="bi bi-eraser"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {{-- Chauffeur Retour --}}
                                <div class="col-md-4">
                                    <div class="card border">
                                        <div class="card-header py-2 text-center fw-semibold small" style="background:rgba(26,84,144,.08)">
                                            CHAUFFEUR — RETOUR
                                        </div>
                                        <div class="card-body p-2">
                                            @if($signature_retour_path)
                                                <div class="text-center mb-2">
                                                    <img src="{{ asset('storage/' . $signature_retour_path) }}" style="max-height:55px;max-width:100%" alt="">
                                                    <div class="small text-muted">Signature actuelle</div>
                                                </div>
                                            @endif
                                            <canvas id="sig-retour" style="width:100%;height:100px;display:block;touch-action:none;cursor:crosshair;border:1px dashed #adb5bd;border-radius:4px;background:#fff;"></canvas>
                                            <div class="mt-1 d-flex justify-content-between align-items-center">
                                                <small class="text-muted">Signer dans le cadre</small>
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-0" @click="clearPad('retour')">
                                                    <i class="bi bi-eraser"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {{-- Bureau de Contrôle --}}
                                <div class="col-md-4">
                                    <div class="card border">
                                        <div class="card-header py-2 text-center fw-semibold small" style="background:rgba(26,84,144,.08)">
                                            BUREAU DE CONTRÔLE
                                        </div>
                                        <div class="card-body p-2">
                                            @if($signature_bureau_path)
                                                <div class="text-center mb-2">
                                                    <img src="{{ asset('storage/' . $signature_bureau_path) }}" style="max-height:55px;max-width:100%" alt="">
                                                    <div class="small text-muted">Signature actuelle</div>
                                                </div>
                                            @endif
                                            <canvas id="sig-bureau" style="width:100%;height:100px;display:block;touch-action:none;cursor:crosshair;border:1px dashed #adb5bd;border-radius:4px;background:#fff;"></canvas>
                                            <div class="mt-1 d-flex justify-content-between align-items-center">
                                                <small class="text-muted">Signer dans le cadre</small>
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-0" @click="clearPad('bureau')">
                                                    <i class="bi bi-eraser"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" wire:click="$set('showFormModal', false)">Annuler</button>
                        <button type="button" class="btn btn-primary" @click="handleSubmit($wire)" wire:loading.attr="disabled">
                            <span wire:loading.remove>{{ $editingId ? 'Enregistrer' : 'Créer la fiche' }}</span>
                            <span wire:loading><i class="bi bi-hourglass-split me-1"></i>Traitement…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- ── MODAL PHOTOS ── --}}
    @if($showPhotoModal)
    @php $sheetForPhotos = $photoSheetId ? \App\Models\VehicleControlSheet::with('photos')->find($photoSheetId) : null; @endphp
    <div class="modal show d-block" tabindex="-1" style="background:rgba(0,0,0,0.45);">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-camera me-2"></i>Photos avant / après — Fiche de contrôle</h5>
                    <button type="button" class="btn-close" wire:click="$set('showPhotoModal', false)"></button>
                </div>
                <div class="modal-body">
                    @if($sheetForPhotos && $sheetForPhotos->photos->count() > 0)
                    <div class="row g-3 mb-4">
                        @php $before = $sheetForPhotos->photos->where('type','before'); $after = $sheetForPhotos->photos->where('type','after'); @endphp
                        <div class="col-md-6">
                            <h6 class="text-muted fw-bold"><i class="bi bi-clock me-1"></i>Avant déplacement ({{ $before->count() }})</h6>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($before as $p)
                                <div class="position-relative" style="width:130px">
                                    <a href="{{ $p->url }}" target="_blank">
                                        <img src="{{ $p->url }}" class="img-thumbnail" style="width:130px;height:95px;object-fit:cover" alt="">
                                    </a>
                                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0"
                                        style="padding:.1rem .3rem;font-size:.65rem"
                                        wire:click="deletePhoto({{ $p->id }})"
                                        wire:confirm="Supprimer cette photo ?"><i class="bi bi-x"></i></button>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted fw-bold"><i class="bi bi-check-circle me-1"></i>Après déplacement ({{ $after->count() }})</h6>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($after as $p)
                                <div class="position-relative" style="width:130px">
                                    <a href="{{ $p->url }}" target="_blank">
                                        <img src="{{ $p->url }}" class="img-thumbnail" style="width:130px;height:95px;object-fit:cover" alt="">
                                    </a>
                                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0"
                                        style="padding:.1rem .3rem;font-size:.65rem"
                                        wire:click="deletePhoto({{ $p->id }})"
                                        wire:confirm="Supprimer cette photo ?"><i class="bi bi-x"></i></button>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <hr>
                    @endif
                    <form wire:submit="savePhotos">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><i class="bi bi-clock me-1 text-warning"></i>Photos AVANT déplacement</label>
                                <input type="file" class="form-control" wire:model="before_photos" multiple accept="image/*" capture="environment">
                                <div class="form-text">Max 8 Mo / photo — caméra disponible sur mobile.</div>
                                @if(!empty($before_photos))
                                    <div class="d-flex flex-wrap gap-2 mt-2">@foreach($before_photos as $index => $photo) @if($photo)<div class="position-relative"><img src="{{ $photo->temporaryUrl() }}" class="rounded border" style="width:92px;height:72px;object-fit:cover"><button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0" wire:click="removePendingPhoto('before', {{ $index }})" title="Retirer"><i class="bi bi-x-lg"></i></button></div>@endif @endforeach</div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><i class="bi bi-check-circle me-1 text-success"></i>Photos APRÈS déplacement</label>
                                <input type="file" class="form-control" wire:model="after_photos" multiple accept="image/*" capture="environment">
                                <div class="form-text">Max 8 Mo / photo — caméra disponible sur mobile.</div>
                                @if(!empty($after_photos))
                                    <div class="d-flex flex-wrap gap-2 mt-2">@foreach($after_photos as $index => $photo) @if($photo)<div class="position-relative"><img src="{{ $photo->temporaryUrl() }}" class="rounded border" style="width:92px;height:72px;object-fit:cover"><button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0" wire:click="removePendingPhoto('after', {{ $index }})" title="Retirer"><i class="bi bi-x-lg"></i></button></div>@endif @endforeach</div>
                                @endif
                            </div>
                        </div>
                        <div class="mt-3 text-end">
                            <button type="button" class="btn btn-outline-secondary me-2" wire:click="$set('showPhotoModal', false)">Fermer</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove><i class="bi bi-cloud-upload me-1"></i>Enregistrer</span>
                                <span wire:loading>Envoi…</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ── MODAL VUE FICHE ── --}}
    @if($showViewModal && $viewingSheet)
    <div class="modal show d-block" tabindex="-1" style="background:rgba(0,0,0,0.45);">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-clipboard-data me-2"></i>Fiche de contrôle — {{ $viewingSheet->vehicle?->registration }}</h5>
                    <button type="button" class="btn-close" wire:click="$set('showViewModal', false)"></button>
                </div>
                <div class="modal-body">
                    @include('livewire.portal.vehicles.partials.control-sheet-view', ['sheet' => $viewingSheet, 'labels' => $labels])
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" wire:click="$set('showViewModal', false)">Fermer</button>
                    <a href="{{ route('vehicles.control-sheets.pdf', $viewingSheet->id) }}"
                       target="_blank"
                       class="btn btn-primary">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Télécharger PDF
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ── SCRIPT SIGNATURE PAD ── --}}
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    <script>
    function sigPads() {
        return {
            pads: {},
            init() {
                // Deux rAF au lieu d'un simple $nextTick : on attend que le
                // modal ait vraiment fini de se peindre (taille finale) avant
                // de lire offsetWidth/offsetHeight, sinon le canvas peut être
                // initialisé avec une résolution 0 ou incorrecte sur mobile.
                requestAnimationFrame(() => requestAnimationFrame(() => {
                    ['depart', 'retour', 'bureau'].forEach(name => this.setupPad(name));
                }));
            },
            setupPad(name) {
                const canvas = document.getElementById('sig-' + name);
                if (!canvas || canvas.offsetWidth === 0) return;
                this.fitCanvas(canvas);
                this.pads[name] = new SignaturePad(canvas, {
                    penColor: '#003366',
                    backgroundColor: 'rgba(255,255,255,0)'
                });
                // Si le cadre change de taille CSS après coup (rotation, clavier
                // mobile qui s'ouvre, images qui finissent de charger…), la
                // résolution interne du canvas doit être recalculée, sinon le
                // trait dessiné se décale par rapport au doigt/stylet.
                const observer = new ResizeObserver(() => this.resizePad(name));
                observer.observe(canvas);
            },
            fitCanvas(canvas) {
                const ratio = Math.max(window.devicePixelRatio || 1, 1);
                canvas.width  = canvas.offsetWidth  * ratio;
                canvas.height = canvas.offsetHeight * ratio;
                canvas.getContext('2d').scale(ratio, ratio);
            },
            resizePad(name) {
                const pad = this.pads[name];
                const canvas = document.getElementById('sig-' + name);
                if (!pad || !canvas || canvas.offsetWidth === 0) return;
                const data = pad.toData();
                this.fitCanvas(canvas);
                pad.clear();
                pad.fromData(data);
            },
            clearPad(name) {
                this.pads[name]?.clear();
            },
            async handleSubmit(wire) {
                const get = (name) => {
                    const p = this.pads[name];
                    return (p && !p.isEmpty()) ? p.toDataURL('image/png') : '';
                };
                await wire.saveSheet(get('depart'), get('retour'), get('bureau'));
            }
        };
    }

    // Combobox "recherche rapide" réutilisable (Chauffeur / Mission liée /
    // Déplacement lié…) — évite les longs <select> natifs illisibles sur mobile.
    function searchSelect({ options, selected, wireName = null }) {
        return {
            options,
            selected,
            query: '',
            open: false,
            get selectedLabel() {
                const o = this.options.find(o => String(o.value) === String(this.selected));
                return o ? o.label : '';
            },
            get filtered() {
                const q = this.query.trim().toLowerCase();
                if (!q) return this.options;
                return this.options.filter(o => o.label.toLowerCase().includes(q));
            },
            choose(value) {
                this.selected = value;
                if (wireName) {
                    this.$wire.set(wireName, value === '' ? null : Number(value));
                }
                this.query = '';
                this.open = false;
            }
        };
    }
    </script>

    {{-- ── MODAL SUPPRESSION ── --}}
    @if($showDeleteModal)
    <div class="modal show d-block" tabindex="-1" style="background:rgba(0,0,0,0.45);">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Confirmer la suppression</h5></div>
                <div class="modal-body">Supprimer cette fiche de contrôle ?</div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" wire:click="$set('showDeleteModal', false)">Annuler</button>
                    <button class="btn btn-danger" wire:click="deleteSheet">Supprimer</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
