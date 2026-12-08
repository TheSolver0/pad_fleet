<?php

namespace App\Livewire\Portal\Stock;

use App\Models\MaterialNeed;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class MaterialNeeds extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $vehicle = '';

    public string $equipment = '';

    public string $status = 'open';

    public function updated($property): void
    {
        $this->resetPage();
    }

    public function satisfy(int $id): void
    {
        abort_unless(auth()->user()?->can('gestion-stock'), 403);
        DB::transaction(function () use ($id) {
            $need = MaterialNeed::findOrFail($id);
            Vehicle::whereKey($need->vehicle_id)->lockForUpdate()->firstOrFail();
            MaterialNeed::whereKey($id)->whereNull('satisfied_at')->update([
                'satisfied_at' => now(), 'satisfied_by' => auth()->id(), 'open_key' => null,
            ]);
        });
    }

    public function render()
    {
        abort_unless(auth()->user()?->can('gestion-stock'), 403);

        return view('livewire.portal.stock.material-needs', [
            'needs' => MaterialNeed::with(['vehicle', 'observations'])->filtered($this->only(['vehicle', 'equipment', 'status']))->latest('observed_at')->paginate(20),
            'vehicles' => Vehicle::orderBy('registration')->get(['id', 'registration']),
            'equipmentLabels' => array_intersect_key(\App\Models\VehicleControlSheet::labels(), \App\Models\VehicleControlSheet::defaultStructure()['outillages']),
        ])->layout('layouts.app');
    }
}
