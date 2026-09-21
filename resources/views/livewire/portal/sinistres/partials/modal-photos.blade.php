@if($showPhotoModal && $photoSinistre)
<div class="modal show d-block" tabindex="-1" style="background:rgba(0,0,0,.45)">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Galerie — Sinistre #{{ $photoSinistre->id }}</h5><button type="button" class="btn-close" wire:click="$set('showPhotoModal', false)"></button></div>
        <div class="modal-body">
            <form wire:submit="uploadPhotos" class="mb-4">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Photos avant</label><input type="file" multiple class="form-control" wire:model="before_photos" accept="image/*">@error('before_photos.*')<span class="text-danger small">{{ $message }}</span>@enderror</div>
                    <div class="col-md-6"><label class="form-label">Photos après</label><input type="file" multiple class="form-control" wire:model="after_photos" accept="image/*">@error('after_photos.*')<span class="text-danger small">{{ $message }}</span>@enderror</div>
                    <div class="col-12"><button class="btn btn-primary" wire:loading.attr="disabled"><i class="bi bi-images me-1"></i>Ajouter les photos</button></div>
                </div>
            </form>
            @foreach(['before' => 'Avant', 'after' => 'Après'] as $type => $label)
                <h6 class="mt-3">{{ $label }}</h6>
                <div class="row g-2">
                    @foreach($photoSinistre->photos->where('type', $type) as $photo)
                        <div class="col-6 col-md-4 position-relative">
                            <a href="{{ asset('storage/'.$photo->file_path) }}" target="_blank" title="Aperçu agrandi"><img src="{{ asset('storage/'.$photo->file_path) }}" alt="Photo {{ strtolower($label) }}" class="w-100 rounded border" style="height:160px;object-fit:cover;cursor:zoom-in"></a>
                            <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" wire:click="deletePhoto({{ $photo->id }})"><i class="bi bi-trash"></i></button>
                        </div>
                    @endforeach
                </div>
                @if($photoSinistre->photos->where('type', $type)->isEmpty())<p class="text-muted small">Aucune photo {{ strtolower($label) }}.</p>@endif
            @endforeach
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" wire:click="$set('showPhotoModal', false)">Fermer</button></div>
    </div></div>
</div>
@endif
