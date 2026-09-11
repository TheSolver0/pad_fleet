<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Demandeur extends Model
{
    use Auditable;

    public const TYPE_PERSON = 'person';
    public const TYPE_DIRECTION = 'direction';
    public const TYPE_DEPARTMENT = 'department';
    public const TYPE_SERVICE = 'service';
    public const TYPE_PARTICULIER = 'particulier';

    protected $fillable = [
        'matricule', 'name', 'demandeur_type', 'service_id', 'person_id', 'direction_id', 'department_id', 'org_service_id', 'contact_phone', 'contact_email', 'notes',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function orgService(): BelongsTo
    {
        return $this->belongsTo(OrgService::class, 'org_service_id');
    }

    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class, 'demandeur_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->demandeur_type) {
            self::TYPE_DIRECTION => 'Direction',
            self::TYPE_DEPARTMENT => 'Département',
            self::TYPE_SERVICE => 'Service',
            self::TYPE_PARTICULIER => 'Particulier',
            default => 'Agent PAD',
        };
    }

    protected static function booted(): void
    {
        static::bootAuditable();
    }
}
