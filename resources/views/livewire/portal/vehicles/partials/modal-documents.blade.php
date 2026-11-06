@if($showDocModal && $docVehicle)
<div class="modal show d-block" tabindex="-1" style="background: rgba(0,0,0,0.4);">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Documents, photos & carte grise — {{ $docVehicle->registration }}</h5>
                <button type="button" class="btn-close" wire:click="closeDocModal"></button>
            </div>
            <div class="modal-body">
                {{-- Documents (assurance, autre) --}}
                <section class="mb-4">
                    <h6 class="fw-600 text-muted mb-2"><i class="bi bi-file-earmark-pdf me-1"></i> Documents</h6>
                    <form wire:submit="uploadDocument" class="row g-2 align-items-end mb-2">
                        <div class="col-md-3">
                            <label class="form-label small">Type</label>
                            <select class="form-select form-select-sm" wire:model="doc_type">
                                <option value="assurance">Assurance</option>
                                <option value="carte_grise">Carte grise (scan)</option>
                                <option value="note_validation">Note de validation</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Échéance</label>
                            <input type="date" class="form-control form-control-sm" wire:model="doc_expires_at">
                        </div>
                        @if($doc_type === 'assurance')
                            <div class="col-md-2"><label class="form-label small">Compagnie</label><input type="text" class="form-control form-control-sm" wire:model="doc_insurance_company"></div>
                            <div class="col-md-2"><label class="form-label small">Police</label><input type="text" class="form-control form-control-sm" wire:model="doc_policy_number"></div>
                            <div class="col-md-2"><label class="form-label small">Début</label><input type="date" class="form-control form-control-sm" wire:model="doc_issued_at"></div>
                        @endif
                        <div class="{{ $doc_type === 'assurance' ? 'col-md-2' : 'col-md-3' }}">
                            <label class="form-label small">Fichier</label>
                            <input type="file" class="form-control form-control-sm" wire:model="doc_file" accept=".pdf,.jpg,.jpeg,.png">
                            @error('doc_file') <span class="small text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Ajouter</button>
                        </div>
                    </form>
                    <ul class="list-group list-group-flush small">
                        @forelse($docVehicle->documents as $doc)
                            <li wire:key="vehicle-doc-{{ $doc->id }}" class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <span><span class="badge bg-light text-dark me-2">{{ $doc->type_label }}</span> {{ $doc->original_name ?: basename($doc->file_path) }} @if($doc->type === 'assurance')<span class="text-muted">— {{ $doc->insurance_company ?: 'Compagnie non renseignée' }}{{ $doc->policy_number ? ' / police '.$doc->policy_number : '' }}{{ $doc->issued_at ? ' / début '.$doc->issued_at->format('d/m/Y') : '' }}</span>@endif @if($doc->expires_at)<span class="text-muted">— Expire {{ $doc->expires_at->format('d/m/Y') }}</span><span class="badge {{ $doc->expires_at->isPast() ? 'bg-danger' : ($doc->expires_at->diffInDays(now()) <= 30 ? 'bg-warning text-dark' : 'bg-success') }} ms-1">{{ $doc->expires_at->isPast() ? 'Expirée' : 'Valide' }}</span>@endif</span>
                                <span>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#document-preview-{{ $doc->id }}" title="Prévisualiser"><i class="bi bi-eye"></i></button>
                                    <a href="{{ asset('storage/' . $doc->file_path) }}" download class="btn btn-sm btn-outline-secondary" title="Télécharger"><i class="bi bi-download"></i></a>
                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteDocument({{ $doc->id }})"><i class="bi bi-trash"></i></button>
                                </span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted py-2">Aucun document.</li>
                        @endforelse
                    </ul>
                    @foreach($docVehicle->documents as $doc)
                        <div class="modal fade" id="document-preview-{{ $doc->id }}" tabindex="-1" aria-labelledby="document-preview-title-{{ $doc->id }}" wire:ignore.self>
                            <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
                                <div class="modal-header"><h5 class="modal-title" id="document-preview-title-{{ $doc->id }}">{{ $doc->original_name ?: 'Document' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body p-0" style="min-height:65vh"><iframe src="{{ asset('storage/' . $doc->file_path) }}" title="Prévisualisation du document" class="border-0 w-100 h-100" style="min-height:65vh"></iframe></div>
                                <div class="modal-footer"><a href="{{ asset('storage/' . $doc->file_path) }}" download class="btn btn-primary"><i class="bi bi-download me-1"></i>Télécharger</a><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button></div>
                            </div></div>
                        </div>
                    @endforeach
                </section>

                {{-- Photos --}}
                <section class="mb-4">
                    <h6 class="fw-600 text-muted mb-2"><i class="bi bi-images me-1"></i> Photos du véhicule</h6>
                    <form wire:submit="uploadPhoto" class="row g-2 align-items-end mb-2">
                        <div class="col-md-3">
                            <label class="form-label small">Photo</label>
                            <input type="file" multiple class="form-control form-control-sm" wire:model="photo_files" accept="image/*">
                            @error('photo_files') <span class="small text-danger">{{ $message }}</span> @enderror
                            @error('photo_files.*') <span class="small text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Légende</label>
                            <input type="text" class="form-control form-control-sm" wire:model="photo_caption" placeholder="ex. Vue avant">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Période / Date prise</label>
                            <input type="date" class="form-control form-control-sm" wire:model="photo_taken_at">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Ajouter photo</button>
                        </div>
                    </form>
                    <div class="row g-2">
                        @foreach($docVehicle->photos as $photo)
                            <div class="col-6 col-md-4 col-lg-3" wire:key="vehicle-photo-{{ $photo->id }}">
                                <div class="position-relative border rounded overflow-hidden bg-light" style="height: 120px;">
                                    <button type="button" class="border-0 bg-transparent p-0 w-100 h-100" data-bs-toggle="modal" data-bs-target="#vehicle-photo-preview-{{ $photo->id }}" title="Agrandir"><img src="{{ asset('storage/' . $photo->file_path) }}" alt="{{ $photo->caption }}" class="w-100 h-100 object-fit-cover"></button>
                                    @if($photo->caption || $photo->taken_at)
                                        <span class="position-absolute bottom-0 start-0 end-0 small bg-dark bg-opacity-75 text-white px-2 py-1 text-truncate">{{ $photo->caption }}{{ $photo->caption && $photo->taken_at ? ' — ' : '' }}{{ $photo->taken_at?->format('d/m/Y') }}</span>
                                    @endif
                                    <button type="button" class="position-absolute top-0 end-0 btn btn-sm btn-danger m-1" wire:click="deletePhoto({{ $photo->id }})" title="Supprimer"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if($docVehicle->photos->isEmpty())
                        <p class="small text-muted mb-0">Aucune photo. Ajoutez des photos du véhicule ci-dessus.</p>
                    @endif
                    @foreach($docVehicle->photos as $photo)
                        <div class="modal fade" id="vehicle-photo-preview-{{ $photo->id }}" tabindex="-1" wire:ignore.self><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content bg-dark"><div class="modal-header border-secondary"><h5 class="modal-title text-white">{{ $photo->caption ?: $photo->original_name }}</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body text-center p-2"><img src="{{ asset('storage/' . $photo->file_path) }}" alt="{{ $photo->caption }}" class="img-fluid" style="max-height:75vh;object-fit:contain"></div></div></div></div>
                    @endforeach
                </section>

                {{-- Historique cartes grises --}}
                <section>
                    <h6 class="fw-600 text-muted mb-2"><i class="bi bi-card-checklist me-1"></i> Historique des cartes grises</h6>
                    <p class="small text-muted">Enregistrez chaque carte grise avec son ID / récépissé, dates de délivrance et d’expiration, et un scan si besoin.</p>
                    <form wire:submit="addCarteGrise" class="row g-2 align-items-end mb-3">
                        <div class="col-md-2">
                            <label class="form-label small">N° récép. / ID</label>
                            <input type="text" class="form-control form-control-sm" wire:model="cg_reference_number" placeholder="ex. 12345">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Délivrance</label>
                            <input type="date" class="form-control form-control-sm" wire:model="cg_issued_at">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Expiration</label>
                            <input type="date" class="form-control form-control-sm" wire:model="cg_expires_at">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Scan (optionnel)</label>
                            <input type="file" class="form-control form-control-sm" wire:model="cg_file" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Notes / Détails</label>
                            <input type="text" class="form-control form-control-sm" wire:model="cg_notes" placeholder="Autres détails">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Enregistrer</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>N° récép. / ID</th>
                                    <th>Délivrance</th>
                                    <th>Expiration</th>
                                    <th>Notes</th>
                                    <th>Fichier</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($docVehicle->carteGrises as $cg)
                                    <tr wire:key="vehicle-cg-{{ $cg->id }}">
                                        <td>{{ $cg->reference_number ?? '—' }}</td>
                                        <td>{{ $cg->issued_at?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ $cg->expires_at?->format('d/m/Y') ?? '—' }}</td>
                                        <td class="small">{{ \Str::limit($cg->notes, 40) ?? '—' }}</td>
                                        <td>
                                            @if($cg->file_path)
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#carte-grise-preview-{{ $cg->id }}" title="Prévisualiser"><i class="bi bi-eye"></i></button>
                                                <a href="{{ asset('storage/' . $cg->file_path) }}" download class="btn btn-sm btn-outline-secondary" title="Télécharger"><i class="bi bi-download"></i></a>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteCarteGrise({{ $cg->id }})"><i class="bi bi-trash"></i></button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted text-center py-3">Aucune carte grise enregistrée.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @foreach($docVehicle->carteGrises as $cg)
                        @if($cg->file_path)
                            <div class="modal fade" id="carte-grise-preview-{{ $cg->id }}" tabindex="-1" wire:ignore.self><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Carte grise — {{ $cg->reference_number ?: $cg->original_name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body p-0" style="min-height:65vh"><iframe src="{{ asset('storage/' . $cg->file_path) }}" class="border-0 w-100 h-100" style="min-height:65vh" title="Prévisualisation carte grise"></iframe></div><div class="modal-footer"><a href="{{ asset('storage/' . $cg->file_path) }}" download class="btn btn-primary"><i class="bi bi-download me-1"></i>Télécharger</a></div></div></div></div>
                        @endif
                    @endforeach
                </section>

                {{-- Fiche de vie — historique kilométrage --}}
                <section class="mt-4">
                    <h6 class="fw-600 text-muted mb-2"><i class="bi bi-speedometer2 me-1"></i> Fiche de vie — historique kilométrage</h6>
                    <p class="small text-muted">Kilométrage actuel : <strong>{{ number_format($docVehicle->mileage ?? 0, 0, ',', ' ') }} km</strong></p>
                    <div class="table-responsive" style="max-height: 220px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Kilométrage</th>
                                    <th>Origine</th>
                                    <th>Saisi par</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($docVehicle->mileageLogs as $log)
                                    <tr wire:key="vehicle-mileage-{{ $log->id }}">
                                        <td>{{ $log->recorded_at?->format('d/m/Y H:i') }}</td>
                                        <td>{{ number_format($log->mileage, 0, ',', ' ') }} km</td>
                                        <td><span class="badge bg-light text-dark">{{ $log->source_label }}</span></td>
                                        <td class="small text-muted">{{ $log->recordedByUser?->name ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted text-center py-3">Aucun relevé enregistré pour l'instant.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" wire:click="closeDocModal">Fermer</button>
            </div>
        </div>
    </div>
</div>
@endif
