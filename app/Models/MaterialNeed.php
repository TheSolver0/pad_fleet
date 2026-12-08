<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialNeed extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['observed_at' => 'date', 'satisfied_at' => 'datetime'];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function observations()
    {
        return $this->hasMany(MaterialNeedObservation::class);
    }

    public function scopeFiltered($query, array $filters)
    {
        return $query->when($filters['vehicle'] ?? null, fn ($q, $v) => $q->where('vehicle_id', $v))
            ->when($filters['equipment'] ?? null, fn ($q, $v) => $q->where('equipment', $v))
            ->when(($filters['status'] ?? '') === 'open', fn ($q) => $q->whereNull('satisfied_at'))
            ->when(($filters['status'] ?? '') === 'satisfied', fn ($q) => $q->whereNotNull('satisfied_at'));
    }
}
