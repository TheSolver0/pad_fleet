<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleReform extends Model
{
    use Auditable;

    protected $fillable = ['vehicle_id', 'decision_date', 'status', 'reason', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['decision_date' => 'date'];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function updatedBy(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }

    protected static function booted(): void
    {
        static::bootAuditable();
    }
}
