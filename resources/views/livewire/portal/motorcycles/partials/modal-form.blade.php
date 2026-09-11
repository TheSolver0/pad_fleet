@if($showFormModal)
<div class="modal show d-block" tabindex="-1" style="background: rgba(0,0,0,0.4);">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ $editingId ? 'Modifier la moto' : 'Nouvelle moto' }}</h5>
                <button type="button" class="btn-close" wire:click="closeFormModal"></button>
            </div>
            <form wire:submit="saveMoto">
                <div class="modal-body">
                    <div class="row g-3">
                        {{-- Ligne 1 : Identité --}}
                        <div class="col-md-4">
                            <label class="form-label">Immatriculation <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('registration') is-invalid @enderror" wire:model="registration">
                            @error('registration') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Marque</label>
                            <select class="form-select" wire:model.live="brand_id">
                                <option value="">— Choisir une marque —</option>
                                @foreach($brands as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Modèle <span class="text-muted">(optionnel)</span></label>
                            <select class="form-select @error('vehicle_model_id') is-invalid @enderror" wire:model="vehicle_model_id">
                                <option value="">— Choisir un modèle —</option>
                                @foreach($vehicleModelsForBrand as $vm)
                                    <option value="{{ $vm->id }}">{{ $vm->name }}</option>
                                @endforeach
                            </select>
                            @error('vehicle_model_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                        {{-- Ligne 2 : Achat --}}
                        <div class="col-md-4">
                            <label class="form-label">Date d'achat</label>
                            <input type="date" class="form-control" wire:model.live="purchase_date">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Prix d'achat (F)</label>
                            <input type="text" class="form-control" wire:model.live="purchase_price" placeholder="ex. 1 234 567,89" inputmode="decimal">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Valeur vénale (calcul auto)</label>
                            <input type="text" class="form-control bg-light" readonly value="{{ $this->computedVenalValue !== null && $this->computedVenalValue !== '' ? $this->computedVenalValue . ' F' : '—' }}">
                        </div>
                        {{-- Ligne 3 : KM, Puissance --}}
                        <div class="col-md-6">
                            <label class="form-label">Kilométrage</label>
                            <input type="number" min="0" class="form-control @error('mileage') is-invalid @enderror" wire:model="mileage">
                            @error('mileage') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Puissance (CV)</label>
                            <input type="number" min="0" class="form-control @error('power') is-invalid @enderror" wire:model="power" placeholder="ex. 15">
                            @error('power') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                        {{-- Ligne 4 : Statut, Garage --}}
                        <div class="col-md-6">
                            <label class="form-label">Statut</label>
                            <select class="form-select @error('status') is-invalid @enderror" wire:model="status">
                                <option value="available">Disponible</option>
                                <option value="in_use">En déplacement</option>
                                <option value="repair">En réparation</option>
                                <option value="out_of_service">Hors service</option>
                            </select>
                            @error('status') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Garage (si en réparation)</label>
                            <select class="form-select" wire:model="garage_id">
                                <option value="">—</option>
                                @foreach($garages as $g)
                                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        {{-- Ligne 5 : Affectation --}}
                        <div class="col-md-6">
                            <label class="form-label">Chauffeur affecté à la moto</label>
                            <select class="form-select" wire:model="assigned_driver_id"><option value="">— Aucun —</option>@foreach($drivers as $driver)<option value="{{ $driver->id }}">{{ $driver->full_name }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Direction affectataire</label>
                            <select class="form-select" wire:model="assigned_direction_id"><option value="">— Aucune —</option>@foreach($directions as $direction)<option value="{{ $direction->id }}">{{ $direction->name }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Département affectataire</label>
                            <select class="form-select" wire:model="assigned_department_id"><option value="">— Aucun —</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Service affectataire</label>
                            <select class="form-select" wire:model="assigned_org_service_id"><option value="">— Aucun —</option>@foreach($orgServices as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Assigné à</label>
                            <div class="input-group">
                                <select class="form-select @error('assigned_person_id') is-invalid @enderror" wire:model.live="assigned_person_id">
                                    <option value="">— Aucune affectation —</option>
                                    @foreach($persons as $person)
                                        <option value="{{ $person->id }}">{{ $person->name }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-outline-primary" wire:click="openQuickAddPerson" title="Ajouter une personne">
                                    <i class="bi bi-plus-lg"></i>
                                </button>
                            </div>
                            @error('assigned_person_id') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Type d'affectation</label>
                            <select class="form-select" wire:model.live="assignment_type">
                                <option value="">— Choisir —</option>
                                @foreach(\App\Models\Vehicle::assignmentTypeOptions() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Période</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="motoperiodIndefinite" wire:model.live="assignment_period_indefinite">
                                <label class="form-check-label small" for="motoperiodIndefinite">Indéfinie</label>
                            </div>
                        </div>
                        @if(!$assignment_period_indefinite)
                        <div class="col-md-4">
                            <label class="form-label">Début affectation</label>
                            <input type="date" class="form-control" wire:model="assignment_start_at">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fin affectation</label>
                            <input type="date" class="form-control" wire:model="assignment_end_at">
                        </div>
                        <div class="col-md-4"></div>
                        @else
                        <div class="col-md-4">
                            <label class="form-label">À partir du (optionnel)</label>
                            <input type="date" class="form-control" wire:model="assignment_start_at">
                        </div>
                        <div class="col-md-4"></div>
                        @endif
                        {{-- Notes --}}
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" rows="2" wire:model="notes"></textarea>
                        </div>

                        {{-- Photos et documents (optionnel) --}}
                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-md-6">
                            <label class="form-label">Photos de la moto (optionnel)</label>
                            <input type="file" class="form-control @error('new_photos.*') is-invalid @enderror" wire:model="new_photos" multiple accept="image/*">
                            @error('new_photos.*') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            <div wire:loading wire:target="new_photos" class="small text-muted mt-1">Téléversement…</div>
                            @if(!empty($new_photos))
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @foreach($new_photos as $p)
                                        @if($p)
                                        <img src="{{ $p->temporaryUrl() }}" class="img-thumbnail" style="width:70px;height:70px;object-fit:cover">
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Documents (carte grise, assurance, autres — optionnel)</label>
                            <div class="input-group mb-1">
                                <select class="form-select" wire:model="new_document_type" style="max-width:160px">
                                    <option value="assurance">Assurance</option>
                                    <option value="carte_grise">Carte grise</option>
                                    <option value="autre">Autre</option>
                                </select>
                                <input type="file" class="form-control @error('new_documents.*') is-invalid @enderror" wire:model="new_documents" multiple>
                            </div>
                            @error('new_documents.*') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            <div wire:loading wire:target="new_documents" class="small text-muted mt-1">Téléversement…</div>
                            @if(!empty($new_documents))
                                <ul class="small mb-0 mt-1">
                                    @foreach($new_documents as $d)
                                        @if($d)
                                        <li><i class="bi bi-file-earmark me-1"></i>{{ $d->getClientOriginalName() }}</li>
                                        @endif
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" wire:click="closeFormModal">Annuler</button>
                    <button type="submit" class="btn btn-primary">{{ $editingId ? 'Enregistrer' : 'Créer' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
