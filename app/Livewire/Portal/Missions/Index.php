<?php

namespace App\Livewire\Portal\Missions;

use App\Models\Demandeur;
use App\Models\Driver;
use App\Models\Mechanic;
use App\Models\Mission;
use App\Models\MissionDocument;
use App\Models\MissionPhoto;
use App\Models\Vehicle;
use App\Models\Region;
use App\Exports\MissionReportExport;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;

class Index extends Component
{
    use WithPagination, WithFileUploads;

    public string $view_mode = 'list'; // list | calendar
    public string $search = '';
    public string $status_filter = '';
    public string $travel_type_filter = '';
    public string $month_calendar = '';
    public string $filter_start = '';
    public string $filter_end = '';

    public bool $showFormModal = false;
    public bool $showDraftPrompt = false;
    public bool $showDeleteModal = false;
    public bool $showApproveModal = false;
    public ?int $editingId = null;
    public ?int $viewingId = null;
    public bool $showViewModal = false;

    public ?int $vehicle_id = null;
    public ?int $driver_id = null;
    public ?int $demandeur_id = null;
    public string $requester_selection = '';
    public string $date_start = '';
    public string $date_end = '';
    public string $km_departure = '';
    public string $km_return = '';
    public string $destination = '';
    public string $raison = '';
    public string $notes = '';
    public string $travel_type = Mission::TYPE_CITY;
    public string $mission_order_number = '';
    public array $technician_ids = [];
    public bool $create_technician = false;
    public string $new_technician_name = '';
    public bool $apply_approve = false;
    public bool $approve_reject = true; // true = approve, false = reject
    
    // Champs pour créer un nouveau demandeur
    public bool $create_demandeur = false;
    public string $new_demandeur_name = '';
    public string $new_demandeur_phone = '';
    public string $new_demandeur_email = '';
    public string $new_demandeur_service = '';
    /** 'particulier' (personne externe, sans lien avec un agent PAD) ou 'person' (agent PAD, sans fiche encore créée). */
    public string $new_demandeur_type = 'particulier';
    public ?int $new_demandeur_direction_id = null;
    public ?int $new_demandeur_department_id = null;
    public ?int $new_demandeur_org_service_id = null;
    public ?int $city_id = null;
    /** Estimation automatique (table de distances villes) — éditable, non bloquante si absente. */
    public string $estimated_distance_km = '';

    // Photos
    public $before_photos = [];
    public $after_photos = [];
    public bool $showPhotoModal = false;
    public ?int $photoMissionId = null;
    public string $photo_type = 'before'; // before or after

    // New city creation
    public bool $create_city = false;
    public string $new_city_name = '';
    public ?int $new_region_id = null;

    // Documents (modal séparé)
    public $documents = [];
    public bool $showDocumentModal = false;
    public ?int $documentMissionId = null;
    public string $document_type = 'autre';
    public string $document_note = '';

    // Lignes documents de validation dans le formulaire (type + note individuelle)
    public array $form_doc_rows = [
        ['file' => null, 'type' => 'ordre_mission', 'note' => '']
    ];

    // Compte-rendu de mission (accessible avec la seule permission "comptes-rendus",
    // ex. rôle Chef Bureau Chauffeurs — ne permet de modifier que ce champ)
    public bool $showCompteRenduModal = false;
    public ?int $compteRenduMissionId = null;
    public string $compte_rendu = '';

    // Rapport
    public bool $showReportModal = false;
    public string $report_start_date = '';
    public string $report_end_date = '';
    public string $report_status = '';
    public ?int $report_demandeur_id = null;

    protected $queryString = [
        'search'        => ['except' => ''],
        'status_filter' => ['except' => ''],
        'view_mode'     => ['except' => 'list'],
        'filter_start'  => ['except' => ''],
        'filter_end'    => ['except' => ''],
    ];
    protected $paginationTheme = 'bootstrap'; 

    public function mount(): void
    {
        if ($this->month_calendar === '') {
            $this->month_calendar = now()->format('Y-m');
        }
        $this->showDraftPrompt = (bool) auth()->user() && app(\App\Services\FormDraftService::class)->find(auth()->user(), 'mission-create');
    }

    protected function rules(): array
    {
        return [
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'demandeur_id' => 'required_without:create_demandeur|exists:demandeurs,id',
            'date_start' => 'required|date',
            'date_end' => 'required|date|after_or_equal:date_start',
            'km_departure' => 'nullable|integer|min:0',
            'km_return' => 'nullable|integer|min:0|gte:km_departure',
            'destination' => 'nullable|string|max:255',
            'raison' => 'nullable|string|max:300',
            'notes' => 'nullable|string',
            'travel_type' => 'required|in:city,out_of_city',
            'mission_order_number' => 'nullable|string|max:100',
            'technician_ids' => 'nullable|array',
            'technician_ids.*' => 'nullable|exists:mechanics,id',
            'new_technician_name' => 'required_if:create_technician,true|string|max:200',
            'new_demandeur_name' => 'required_if:create_demandeur,true|string|max:200',
            'new_demandeur_phone' => 'nullable|string|max:30',
            'new_demandeur_email' => 'nullable|email|max:150',
            'new_demandeur_service' => 'nullable|string|max:200',
            'new_demandeur_direction_id' => 'nullable|required_if:new_demandeur_type,direction|exists:directions,id',
            'new_demandeur_department_id' => 'nullable|required_if:new_demandeur_type,department|exists:departments,id',
            'new_demandeur_org_service_id' => 'nullable|required_if:new_demandeur_type,service|exists:org_services,id',
            'city_id' => 'nullable|exists:cities,id',
            'estimated_distance_km' => 'nullable|integer|min:0',
            'new_city_name' => 'nullable|required_if:create_city,true|string|max:100',
            'new_region_id' => 'nullable|exists:regions,id',
            'form_doc_rows.*.file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];
    }

    /**
     * Le rôle "Chef Bureau Chauffeurs" peut consulter le planning mais ne peut ni créer,
     * modifier, approuver ni supprimer une mission — seulement ajouter le compte-rendu
     * (cf. openCompteRenduModal/saveCompteRendu ci-dessous). Les autres rôles/comptes
     * conservent le comportement existant (pas de restriction supplémentaire).
     */
    private function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && $user->hasRole('Chef Bureau Chauffeurs') && ! $user->can('planning-missions')) {
            abort(403, "Ce compte ne peut que consulter le planning et ajouter le compte-rendu de mission.");
        }
    }

    public function openCreate(): void
    {
        $this->authorizeManage();
        if (auth()->user() && app(\App\Services\FormDraftService::class)->find(auth()->user(), 'mission-create')) {
            $this->showDraftPrompt = true;
            return;
        }
        $this->resetForm();
        $this->editingId = null;
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeManage();
        $m = Mission::findOrFail($id);
        $this->editingId = $m->id;
        $this->vehicle_id = $m->vehicle_id;
        $this->driver_id = $m->driver_id;
        $this->demandeur_id = $m->demandeur_id;
        $this->requester_selection = match ($m->demandeur?->demandeur_type) {
            Demandeur::TYPE_DIRECTION => $m->demandeur->direction_id ? 'direction:'.$m->demandeur->direction_id : 'demandeur:'.$m->demandeur_id,
            Demandeur::TYPE_DEPARTMENT => $m->demandeur->department_id ? 'department:'.$m->demandeur->department_id : 'demandeur:'.$m->demandeur_id,
            Demandeur::TYPE_SERVICE => $m->demandeur->org_service_id ? 'service:'.$m->demandeur->org_service_id : 'demandeur:'.$m->demandeur_id,
            default => 'demandeur:'.$m->demandeur_id,
        };
        $this->date_start = $m->date_start->format('Y-m-d');
        $this->date_end = $m->date_end->format('Y-m-d');
        $this->km_departure = $m->km_departure !== null ? (string) $m->km_departure : '';
        $this->km_return = $m->km_return !== null ? (string) $m->km_return : '';
        $this->destination = $m->destination ?? '';
        $this->raison = $m->raison ?? '';
        $this->notes = $m->notes ?? '';
        $this->travel_type = $m->travel_type ?: Mission::TYPE_CITY;
        $this->mission_order_number = $m->mission_order_number ?? '';
        $this->city_id = $m->city_id;
        $this->estimated_distance_km = $m->estimated_distance_km !== null ? (string) $m->estimated_distance_km : '';
        $this->technician_ids = $m->technicians()->pluck('mechanics.id')->map(fn ($id) => (string) $id)->all();
        $this->showFormModal = true;
    }

    public function saveMission(): void
    {
        $this->authorizeManage();
        if (! $this->create_demandeur) {
            $this->resolveRequesterSelection();
        }
        // Créer le demandeur AVANT validation si nécessaire
        if ($this->create_demandeur && $this->new_demandeur_name) {
            $demandeur = Demandeur::create([
                'name' => $this->new_demandeur_name,
                'contact_phone' => $this->new_demandeur_phone ?: null,
                'contact_email' => $this->new_demandeur_email ?: null,
                'demandeur_type' => in_array($this->new_demandeur_type, [Demandeur::TYPE_PERSON, Demandeur::TYPE_PARTICULIER, Demandeur::TYPE_DIRECTION, Demandeur::TYPE_DEPARTMENT, Demandeur::TYPE_SERVICE], true)
                    ? $this->new_demandeur_type
                    : Demandeur::TYPE_PARTICULIER,
                'direction_id' => $this->new_demandeur_type === Demandeur::TYPE_DIRECTION ? $this->new_demandeur_direction_id : null,
                'department_id' => $this->new_demandeur_type === Demandeur::TYPE_DEPARTMENT ? $this->new_demandeur_department_id : null,
                'org_service_id' => $this->new_demandeur_type === Demandeur::TYPE_SERVICE ? $this->new_demandeur_org_service_id : null,
            ]);
            $this->demandeur_id = $demandeur->id;
        }
        
        // Réutiliser une ville existante, quelle que soit la casse, afin d'éviter les doublons.
        if ($this->create_city && $this->new_city_name) {
            $cityName = trim($this->new_city_name);
            $city = \App\Models\City::whereRaw('LOWER(name) = ?', [mb_strtolower($cityName)])->first();
            if (! $city) {
                if (! $this->new_region_id) {
                    $this->addError('new_region_id', 'La région est requise pour enregistrer une nouvelle ville.');
                    return;
                }
                $city = \App\Models\City::create([
                    'name' => $cityName,
                    'region_id' => $this->new_region_id,
                    'region' => Region::whereKey($this->new_region_id)->value('name'),
                    'is_active' => true,
                ]);
            }
            $this->city_id = $city->id;
            $this->destination = trim($this->destination) ?: $city->name;
        }
        
        // Créer le technicien AVANT validation si nécessaire (technicien non répertorié)
        if ($this->create_technician && $this->new_technician_name) {
            $parts = preg_split('/\s+/', trim($this->new_technician_name), 2);
            $technician = Mechanic::create([
                'first_name' => $parts[0],
                'last_name' => $parts[1] ?? '',
                'is_active' => true,
            ]);
            $this->technician_ids[] = (string) $technician->id;
        }

        // Maintenant valider après création
        $this->validate();

        $data = [
            'vehicle_id' => $this->vehicle_id,
            'driver_id' => $this->driver_id,
            'demandeur_id' => $this->demandeur_id,
            'date_start' => $this->date_start,
            'date_end' => $this->date_end,
            'km_departure' => $this->km_departure ? (int) $this->km_departure : null,
            'km_return' => $this->km_return ? (int) $this->km_return : null,
            'destination' => $this->destination ?: null,
            'raison' => $this->raison ?: null,
            'city_id' => $this->city_id ?: null,
            'estimated_distance_km' => $this->estimated_distance_km !== '' ? (int) $this->estimated_distance_km : null,
            'notes' => $this->notes ?: null,
            'travel_type' => $this->travel_type,
            'mission_order_number' => $this->mission_order_number ?: null,
        ];
        if ($this->editingId) {
            $mission = Mission::findOrFail($this->editingId);
            try {
                \Illuminate\Support\Facades\DB::transaction(function () use ($mission, $data): void {
                    $mission->update($data);
                    if ($mission->status === Mission::STATUS_COMPLETED && $mission->vehicle && $mission->km_return !== null) {
                        $mission->vehicle->logMileage($mission->km_return, \App\Models\VehicleMileageLog::SOURCE_MISSION, $mission->id, auth()->id(), $mission->date_end);
                    }
                    $mission->technicians()->sync(array_filter(array_map('intval', $this->technician_ids)));
                });
            } catch (\InvalidArgumentException $exception) {
                $this->addError('km_return', $exception->getMessage());
                return;
            }
            $this->dispatch('notify', type: 'success', message: 'Mission mise à jour.');
        } else {
            $mission = Mission::create(array_merge($data, ['status' => Mission::STATUS_PENDING]));
            $mission->technicians()->sync(array_filter(array_map('intval', $this->technician_ids)));
            $mission->computeDistance();
            $this->dispatch('notify', type: 'success', message: 'Réservation créée.');
        }

        // Enregistrer les documents de validation joints au formulaire
        foreach ($this->form_doc_rows as $row) {
            if (!empty($row['file'])) {
                MissionDocument::storeUpload($mission, $row['file'], $row['type'], $row['note'] ?: null);
            }
        }

        $this->showFormModal = false;
        $this->deleteDraft();
        $this->resetForm();
    }

    public function resumeDraft(): void
    {
        $this->authorizeManage();
        $draft = auth()->user() ? app(\App\Services\FormDraftService::class)->find(auth()->user(), 'mission-create') : null;
        if (! $draft) {
            $this->showDraftPrompt = false;
            return;
        }
        foreach ($draft->payload as $property => $value) {
            if (property_exists($this, $property)) {
                $this->{$property} = $value;
            }
        }
        $this->editingId = null;
        $this->showDraftPrompt = false;
        $this->showFormModal = true;
    }

    public function discardDraft(): void
    {
        $this->authorizeManage();
        $this->deleteDraft();
        $this->showDraftPrompt = false;
    }

    public function updated(string $property, mixed $value = null): void
    {
        if (! $this->showFormModal || $this->editingId || str_starts_with($property, 'form_doc_rows')) {
            return;
        }
        $this->saveDraft();
    }

    private function saveDraft(): void
    {
        if (! auth()->user()) {
            return;
        }
        app(\App\Services\FormDraftService::class)->save(auth()->user(), 'mission-create', [
            'vehicle_id' => $this->vehicle_id, 'driver_id' => $this->driver_id, 'demandeur_id' => $this->demandeur_id,
            'requester_selection' => $this->requester_selection, 'date_start' => $this->date_start, 'date_end' => $this->date_end,
            'km_departure' => $this->km_departure, 'km_return' => $this->km_return, 'destination' => $this->destination,
            'raison' => $this->raison, 'notes' => $this->notes, 'travel_type' => $this->travel_type,
            'mission_order_number' => $this->mission_order_number, 'technician_ids' => $this->technician_ids,
            'create_technician' => $this->create_technician, 'new_technician_name' => $this->new_technician_name,
            'create_demandeur' => $this->create_demandeur, 'new_demandeur_name' => $this->new_demandeur_name,
            'new_demandeur_phone' => $this->new_demandeur_phone, 'new_demandeur_email' => $this->new_demandeur_email,
            'new_demandeur_service' => $this->new_demandeur_service, 'new_demandeur_type' => $this->new_demandeur_type,
            'new_demandeur_direction_id' => $this->new_demandeur_direction_id, 'new_demandeur_department_id' => $this->new_demandeur_department_id,
            'new_demandeur_org_service_id' => $this->new_demandeur_org_service_id, 'city_id' => $this->city_id,
            'estimated_distance_km' => $this->estimated_distance_km, 'create_city' => $this->create_city,
            'new_city_name' => $this->new_city_name, 'new_region_id' => $this->new_region_id,
        ]);
    }

    private function deleteDraft(): void
    {
        if (auth()->user()) {
            app(\App\Services\FormDraftService::class)->forget(auth()->user(), 'mission-create');
        }
    }

    public function openApproveModal(int $id): void
    {
        $this->authorizeManage();
        $this->editingId = $id;
        $this->approve_reject = true;
        $this->showApproveModal = true;
    }

    public function approveOrReject(): void
    {
        $this->authorizeManage();
        if (!$this->editingId) {
            return;
        }
        $m = Mission::findOrFail($this->editingId);
        $m->update([
            'status' => $this->approve_reject ? Mission::STATUS_PROGRAMMED : Mission::STATUS_REJECTED,
            'approved_by' => Auth::user()->id,
            'approved_at' => now(),
        ]);
        $this->dispatch('notify', type: 'success', message: $this->approve_reject ? 'Mission programmée.' : 'Mission refusée.');
        $this->showApproveModal = false;
        $this->editingId = null;
    }

    public function markInProgress(int $id): void
    {
        $m = Mission::with('vehicle')->findOrFail($id);
        \Illuminate\Support\Facades\DB::transaction(function () use ($m): void {
            $m->update(['status' => Mission::STATUS_IN_PROGRESS]);
            $m->vehicle?->update(['status' => Vehicle::STATUS_IN_USE]);
        });
        $this->dispatch('notify', type: 'success', message: 'Mission marquée en cours.');
    }

    public function markProgrammed(int $id): void
    {
        $m = Mission::findOrFail($id);
        $m->update(['status' => Mission::STATUS_PROGRAMMED]);
        $this->dispatch('notify', type: 'success', message: 'Mission programmée.');
    }

    public function markPostponed(int $id): void
    {
        $m = Mission::findOrFail($id);
        $m->update(['status' => Mission::STATUS_POSTPONED]);
        $this->dispatch('notify', type: 'success', message: 'Mission reportée.');
    }

    public function markCompleted(int $id): void
    {
        $m = Mission::with('vehicle')->findOrFail($id);
        if ($m->km_departure !== null && $m->km_return !== null && $m->km_return < $m->km_departure) {
            $this->addError('km_return', 'Le compteur d’arrivée doit être supérieur ou égal au compteur de départ.');
            return;
        }
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($m): void {
                $m->computeDistance();
                if ($m->vehicle && $m->km_return !== null) {
                    $m->vehicle->logMileage($m->km_return, \App\Models\VehicleMileageLog::SOURCE_MISSION, $m->id, auth()->id(), $m->date_end);
                }
                $m->update(['status' => Mission::STATUS_COMPLETED]);
                $m->vehicle?->update(['status' => Vehicle::STATUS_AVAILABLE]);
            });
        } catch (\InvalidArgumentException $exception) {
            $this->addError('km_return', $exception->getMessage());
            return;
        }
        $this->dispatch('notify', type: 'success', message: 'Mission marquée terminée.');
    }

    /**
     * Ajout/édition du compte-rendu de mission — accessible avec la seule permission
     * "comptes-rendus" (ex. rôle Chef Bureau Chauffeurs), sans droits sur le reste de la mission.
     */
    public function openCompteRenduModal(int $missionId): void
    {
        abort_unless(auth()->user()?->can('comptes-rendus') || auth()->user()?->can('planning-missions'), 403);
        $m = Mission::findOrFail($missionId);
        $this->compteRenduMissionId = $m->id;
        $this->compte_rendu = $m->compte_rendu ?? '';
        $this->showCompteRenduModal = true;
    }

    public function saveCompteRendu(): void
    {
        abort_unless(auth()->user()?->can('comptes-rendus') || auth()->user()?->can('planning-missions'), 403);
        $this->validate(['compte_rendu' => 'nullable|string']);
        if ($this->compteRenduMissionId) {
            Mission::whereKey($this->compteRenduMissionId)->update([
                'compte_rendu' => $this->compte_rendu ?: null,
                'compte_rendu_by' => auth()->id(),
                'compte_rendu_at' => now(),
            ]);
            $this->dispatch('notify', type: 'success', message: 'Compte-rendu enregistré.');
        }
        $this->showCompteRenduModal = false;
        $this->compteRenduMissionId = null;
        $this->compte_rendu = '';
    }

    public function closeCompteRenduModal(): void
    {
        $this->showCompteRenduModal = false;
        $this->compteRenduMissionId = null;
        $this->compte_rendu = '';
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizeManage();
        $this->editingId = $id;
        $this->showDeleteModal = true;
    }

    public function deleteMission(): void
    {
        $this->authorizeManage();
        if ($this->editingId) {
            Mission::findOrFail($this->editingId)->delete();
            $this->dispatch('notify', type: 'success', message: 'Mission supprimée.');
        }
        $this->showDeleteModal = false;
        $this->editingId = null;
    }

    private function resetForm(): void
    {
        $this->vehicle_id = null;
        $this->driver_id = null;
        $this->demandeur_id = null;
        $this->requester_selection = '';
        $this->date_start = '';
        $this->date_end = '';
        $this->km_departure = '';
        $this->km_return = '';
        $this->destination = '';
        $this->raison = '';
        $this->notes = '';
        $this->travel_type = Mission::TYPE_CITY;
        $this->mission_order_number = '';
        $this->technician_ids = [];
        $this->create_technician = false;
        $this->new_technician_name = '';
        $this->create_demandeur = false;
        $this->new_demandeur_name = '';
        $this->new_demandeur_phone = '';
        $this->new_demandeur_email = '';
        $this->new_demandeur_service = '';
        $this->new_demandeur_type = 'particulier';
        $this->new_demandeur_direction_id = null;
        $this->new_demandeur_department_id = null;
        $this->new_demandeur_org_service_id = null;
        $this->city_id = null;
        $this->estimated_distance_km = '';
        $this->before_photos = [];
        $this->after_photos = [];
        $this->create_city = false;
        $this->new_city_name = '';
        $this->new_region_id = null;
        $this->documents = [];
        $this->form_doc_rows = [['file' => null, 'type' => 'ordre_mission', 'note' => '']];
        $this->resetValidation();
    }

    public function updatedCreateCity(): void
    {
        if (!$this->create_city) {
            $this->reset(['new_city_name', 'new_region_id']);
            $this->city_id = null;
        } else {
            $this->city_id = null; // Désélectionner la ville existante
            if ($this->new_city_name === '' && trim($this->destination) !== '') {
                $this->new_city_name = trim($this->destination);
            }
        }
    }

    public function updatedNewDemandeurType(): void
    {
        $this->new_demandeur_direction_id = null;
        $this->new_demandeur_department_id = null;
        $this->new_demandeur_org_service_id = null;
    }

    public function updatedNewDemandeurDirectionId(): void
    {
        $this->new_demandeur_name = \App\Models\Direction::find($this->new_demandeur_direction_id)?->name ?? '';
    }

    public function updatedNewDemandeurDepartmentId(): void
    {
        $this->new_demandeur_name = \App\Models\Department::find($this->new_demandeur_department_id)?->name ?? '';
    }

    public function updatedNewDemandeurOrgServiceId(): void
    {
        $this->new_demandeur_name = \App\Models\OrgService::find($this->new_demandeur_org_service_id)?->name ?? '';
    }

    private function resolveRequesterSelection(): void
    {
        // Compatibilité avec les appels existants qui renseignent directement demandeur_id.
        if ($this->requester_selection === '' && $this->demandeur_id) {
            return;
        }
        if (! str_contains($this->requester_selection, ':')) {
            $this->demandeur_id = null;
            return;
        }

        [$type, $rawId] = explode(':', $this->requester_selection, 2);
        $id = (int) $rawId;
        if ($type === 'demandeur') {
            $this->demandeur_id = Demandeur::whereKey($id)->value('id');
            return;
        }

        $definitions = [
            'direction' => [Demandeur::TYPE_DIRECTION, \App\Models\Direction::class, 'direction_id'],
            'department' => [Demandeur::TYPE_DEPARTMENT, \App\Models\Department::class, 'department_id'],
            'service' => [Demandeur::TYPE_SERVICE, \App\Models\OrgService::class, 'org_service_id'],
        ];
        if (! isset($definitions[$type])) {
            $this->demandeur_id = null;
            return;
        }

        [$requesterType, $modelClass, $foreignKey] = $definitions[$type];
        $organisation = $modelClass::find($id);
        if (! $organisation) {
            $this->demandeur_id = null;
            return;
        }

        $requester = Demandeur::firstOrCreate(
            ['demandeur_type' => $requesterType, $foreignKey => $organisation->id],
            ['name' => $organisation->name]
        );
        $this->demandeur_id = $requester->id;
    }

    /**
     * Suggère automatiquement une distance estimée (table city_distances, référence Douala)
     * dès qu'une ville de destination est choisie. Reste éditable, non bloquant si absente.
     */
    public function updatedCityId(): void
    {
        if (! $this->city_id) {
            $this->estimated_distance_km = '';
            return;
        }
        if (trim($this->destination) === '') {
            $this->destination = (string) \App\Models\City::whereKey($this->city_id)->value('name');
        }
        $doualaId = \App\Models\City::where('name', 'Douala')->value('id');
        if ($doualaId) {
            $distance = \App\Models\CityDistance::between($doualaId, $this->city_id);
            $this->estimated_distance_km = $distance !== null ? (string) $distance : '';
        }
    }

    public function openPhotoModal(int $missionId, string $type = 'before'): void
    {
        $this->photoMissionId = $missionId;
        $this->photo_type = $type;
        $this->before_photos = [];
        $this->after_photos = [];
        $this->showPhotoModal = true;
    }

    public function savePhotos(): void
    {
        $this->validate([
            'before_photos.*' => 'image|max:5120', // 5MB max
            'after_photos.*' => 'image|max:5120',
        ]);

        $mission = Mission::findOrFail($this->photoMissionId);

        // Save before photos
        if ($this->before_photos) {
            foreach ($this->before_photos as $photo) {
                MissionPhoto::storeUpload($mission, $photo, 'before');
            }
        }

        // Save after photos
        if ($this->after_photos) {
            foreach ($this->after_photos as $photo) {
                MissionPhoto::storeUpload($mission, $photo, 'after');
            }
        }

        $this->dispatch('notify', type: 'success', message: 'Photos enregistrées.');
        $this->showPhotoModal = false;
        $this->before_photos = [];
        $this->after_photos = [];
    }

    public function deletePhoto(int $photoId): void
    {
        $photo = MissionPhoto::findOrFail($photoId);
        $photo->delete();
        $this->dispatch('notify', type: 'success', message: 'Photo supprimée.');
    }

    public function addFormDocRow(): void
    {
        $this->form_doc_rows[] = ['file' => null, 'type' => 'ordre_mission', 'note' => ''];
    }

    public function removeFormDocRow(int $index): void
    {
        if (count($this->form_doc_rows) > 1) {
            array_splice($this->form_doc_rows, $index, 1);
        }
    }

    public function openDocumentModal(int $missionId): void
    {
        $this->documentMissionId = $missionId;
        $this->documents = [];
        $this->document_type = 'autre';
        $this->showDocumentModal = true;
    }

    public function saveDocuments(): void
    {
        $this->validate([
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png,gif|max:10240', // 10MB max
        ]);

        $mission = Mission::findOrFail($this->documentMissionId);

        if ($this->documents) {
            foreach ($this->documents as $document) {
                MissionDocument::storeUpload($mission, $document, $this->document_type, $this->document_note ?: null);
            }
        }

        $this->dispatch('notify', type: 'success', message: 'Documents enregistrés.');
        $this->showDocumentModal = false;
        $this->documents = [];
        $this->document_note = '';
    }

    public function deleteDocument(int $documentId): void
    {
        $document = MissionDocument::findOrFail($documentId);
        $document->delete();
        $this->dispatch('notify', type: 'success', message: 'Document supprimé.');
    }

    public function resetPeriodFilter(): void
    {
        $this->filter_start = '';
        $this->filter_end   = '';
        $this->resetPage();
    }

    public function openView(int $id): void
    {
        $this->viewingId = $id;
        $this->showViewModal = true;
    }

    public function openReportModal(): void
    {
        $this->report_start_date = now()->startOfMonth()->format('Y-m-d');
        $this->report_end_date = now()->endOfMonth()->format('Y-m-d');
        $this->report_status = '';
        $this->report_demandeur_id = null;
        $this->showReportModal = true;
    }

    public function exportReport()
    {
        $this->validate([
            'report_start_date' => 'required|date',
            'report_end_date' => 'required|date|after_or_equal:report_start_date',
        ]);

        $filename = 'rapport-missions-' . now()->format('Y-m-d-H-i-s') . '.xlsx';

        return Excel::download(
            new MissionReportExport(
                $this->report_start_date,
                $this->report_end_date,
                $this->report_status ?: null,
                $this->report_demandeur_id
            ),
            $filename
        );
    }

    public function getCalendarMissionsProperty(): \Illuminate\Support\Collection
    {
        [$y, $m] = explode('-', $this->month_calendar);
        $start = \Carbon\Carbon::createFromDate((int) $y, (int) $m, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        return Mission::query()
            ->with(['vehicle:id,registration', 'driver:id,first_name,last_name', 'demandeur:id,name'])
            ->whereBetween('date_start', [$start, $end])
            ->orWhereBetween('date_end', [$start, $end])
            ->orderBy('date_start')
            ->get();
    }

    public function render(): View
    {
        $query = Mission::query()->with(['vehicle:id,registration', 'driver:id,first_name,last_name', 'demandeur:id,name', 'technicians:id,first_name,last_name'])->withCount('controlSheets');
        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->whereHas('vehicle', fn ($q2) => $q2->where('registration', 'like', '%' . $this->search . '%'))
                    ->orWhereHas('demandeur', fn ($q2) => $q2->where('name', 'like', '%' . $this->search . '%'))
                    ->orWhere('destination', 'like', '%' . $this->search . '%');
            });
        }
        if ($this->status_filter !== '') {
            if ($this->status_filter === Mission::STATUS_PROGRAMMED) {
                $query->whereIn('status', [Mission::STATUS_PROGRAMMED, Mission::STATUS_APPROVED]);
            } else {
                $query->where('status', $this->status_filter);
            }
        }
        if ($this->travel_type_filter !== '') {
            $query->where('travel_type', $this->travel_type_filter);
        }
        if ($this->filter_start !== '') {
            $query->where('date_start', '>=', $this->filter_start . ' 00:00:00');
        }
        if ($this->filter_end !== '') {
            $query->where('date_start', '<=', $this->filter_end . ' 23:59:59');
        }
        $missions = $query->orderByDesc('date_start')->paginate(12);
        $vehicles = Vehicle::automobiles()
            ->where(fn ($q) => $q->where('status', Vehicle::STATUS_AVAILABLE)->orWhere('id', $this->vehicle_id))
            ->orderBy('registration')
            ->get(['id', 'registration']);
        $drivers = Driver::query()
            ->where(fn ($q) => $q->where('is_available', true)->orWhere('id', $this->driver_id))
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name']);
        $demandeurs = Demandeur::orderBy('name')->get(['id', 'name']);
        $directDemandeurs = Demandeur::whereIn('demandeur_type', [Demandeur::TYPE_PERSON, Demandeur::TYPE_PARTICULIER])
            ->orWhereNull('demandeur_type')->orderBy('name')->get(['id', 'name']);
        $technicians = Mechanic::where('is_active', true)->orderBy('last_name')->get(['id', 'first_name', 'last_name']);
        $cities = \App\Models\City::active()->orderBy('name')->get(['id', 'name', 'region']);
        $regions = Region::orderBy('name')->get(['id', 'name']);
        $directions = \App\Models\Direction::orderBy('name')->get(['id', 'name']);
        $departments = \App\Models\Department::orderBy('name')->get(['id', 'name']);
        $orgServices = \App\Models\OrgService::orderBy('name')->get(['id', 'name']);
        $viewingMission = $this->viewingId
            ? Mission::with(['vehicle.vehicleModel.brand', 'driver', 'demandeur.direction', 'demandeur.department', 'demandeur.orgService', 'city', 'documents', 'photos', 'controlSheets.photos', 'approvedByUser', 'compteRenduByUser'])->find($this->viewingId)
            : null;

        return view('livewire.portal.missions.index', [
            'missions' => $missions,
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'demandeurs' => $demandeurs,
            'directDemandeurs' => $directDemandeurs,
            'technicians' => $technicians,
            'cities' => $cities,
            'regions' => $regions,
            'directions' => $directions,
            'departments' => $departments,
            'orgServices' => $orgServices,
            'viewingMission' => $viewingMission,
            'travelTypeOptions' => Mission::travelTypeOptions(),
        ])->layout('layouts.app', ['title' => 'Déplacements']);
    }
}
