<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Vehicle extends Model
{
    use Auditable;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_IN_USE = 'in_use';

    public const STATUS_REPAIR = 'repair';

    public const STATUS_OUT_OF_SERVICE = 'out_of_service';

    public const CATEGORY_LEGER = 'leger';

    public const CATEGORY_UTILITAIRE = 'utilitaire';

    public const CATEGORY_LOURD = 'lourd';

    public const CATEGORY_MOTO = 'moto';

    public const CATEGORY_BUS = 'bus';

    public const CATEGORY_4X4 = '4x4';

    public const CATEGORY_CAMIONNETTE = 'camionnette';

    public const CATEGORY_OTHER = 'autre';

    /** Libellés des catégories pour les selects */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_LEGER => 'Léger',
            self::CATEGORY_UTILITAIRE => 'Utilitaire',
            self::CATEGORY_CAMIONNETTE => 'Camionnette',
            self::CATEGORY_4X4 => '4×4 / Tout-terrain',
            self::CATEGORY_LOURD => 'Lourd / Poids lourd',
            self::CATEGORY_BUS => 'Bus / Minibus',
            self::CATEGORY_MOTO => 'Moto / Deux-roues',
            self::CATEGORY_OTHER => 'Autre',
        ];
    }

    /** Categories available when managing automobiles (motorcycles have their own module). */
    public static function automobileCategoryOptions(): array
    {
        return array_filter(
            self::categoryOptions(),
            fn (string $category): bool => $category !== self::CATEGORY_MOTO,
            ARRAY_FILTER_USE_KEY
        );
    }

    public function getCategoryLabelAttribute(): ?string
    {
        return $this->category ? (self::categoryOptions()[$this->category] ?? $this->category) : null;
    }

    /** Types d'affectation véhicule → personne */
    public const ASSIGNMENT_DOTATION = 'dotation';

    public const ASSIGNMENT_AFFECTATION = 'affectation';

    public const ASSIGNMENT_LIAISON = 'liaison';

    public const ASSIGNMENT_LUCATELLI = 'lucatelli';

    public const ASSIGNMENT_SEC_SURETE = 'sec_surete';

    public const ASSIGNMENT_TRAVAUX = 'travaux';

    public const ASSIGNMENT_MISSIONS = 'missions';

    public const ASSIGNMENT_TRANSPORT_VIP = 'transport_vip';

    public static function assignmentTypeOptions(): array
    {
        return [
            self::ASSIGNMENT_DOTATION => 'Dotation',
            self::ASSIGNMENT_AFFECTATION => 'Affectation',
            self::ASSIGNMENT_LIAISON => 'Liaison',
            self::ASSIGNMENT_LUCATELLI => 'LUCATELLI',
            self::ASSIGNMENT_SEC_SURETE => 'Séc. / Sûreté',
            self::ASSIGNMENT_TRAVAUX => 'Travaux',
            self::ASSIGNMENT_MISSIONS => 'Missions',
            self::ASSIGNMENT_TRANSPORT_VIP => 'Transport hôtes VIP',
        ];
    }

    public function getAssignmentTypeLabelAttribute(): ?string
    {
        return $this->assignment_type ? (self::assignmentTypeOptions()[$this->assignment_type] ?? $this->assignment_type) : null;
    }

    /** Types pour lesquels la période est typiquement indéfinie (ex. Dotation) */
    public static function assignmentTypesIndefiniteByDefault(): array
    {
        return [self::ASSIGNMENT_DOTATION];
    }

    public function isAssignmentPeriodIndefinite(): bool
    {
        return $this->assignment_end_at === null && $this->assigned_person_id !== null;
    }

    /** Libellé période d'affectation pour affichage */
    public function getAssignmentPeriodLabelAttribute(): ?string
    {
        if (! $this->assigned_person_id) {
            return null;
        }
        if ($this->assignment_end_at === null) {
            return $this->assignment_start_at
                ? 'À partir du '.$this->assignment_start_at->format('d/m/Y').' (indéfini)'
                : 'Indéfini';
        }
        $from = $this->assignment_start_at ? $this->assignment_start_at->format('d/m/Y') : '?';

        return $from.' — '.$this->assignment_end_at->format('d/m/Y');
    }

    /** Années pour amortissement linéaire valeur vénale */
    private const VENAL_DEPRECIATION_YEARS = 8;

    /** Années avant mise à la réforme (généralement 10-15 ans) */
    /** PAD operational threshold used by the reform workflow. */
    public const REFORM_YEARS = 5;

    protected $fillable = [
        'registration', 'vehicle_model_id', 'brand_id', 'category', 'purchase_date', 'purchase_price',
        'venal_value', 'mileage', 'power', 'status', 'garage_id',
        'assigned_person_id', 'assigned_driver_id', 'assigned_direction_id', 'assigned_department_id',
        'assigned_org_service_id', 'assignment_type', 'assignment_start_at', 'assignment_end_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'assignment_start_at' => 'date',
            'assignment_end_at' => 'date',
            'purchase_price' => 'decimal:2',
            'venal_value' => 'decimal:2',
            'mileage' => 'integer',
            'power' => 'integer',
        ];
    }

    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class, 'vehicle_model_id');
    }

    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }

    public function garage(): BelongsTo
    {
        return $this->belongsTo(Garage::class);
    }

    public function assignedPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'assigned_person_id');
    }

    public function assignedDriver(): BelongsTo { return $this->belongsTo(Driver::class, 'assigned_driver_id'); }
    public function assignedDirection(): BelongsTo { return $this->belongsTo(Direction::class, 'assigned_direction_id'); }
    public function assignedDepartment(): BelongsTo { return $this->belongsTo(Department::class, 'assigned_department_id'); }
    public function assignedOrgService(): BelongsTo { return $this->belongsTo(OrgService::class, 'assigned_org_service_id'); }

    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VehiclePhoto::class)->orderBy('sort_order');
    }

    public function carteGrises(): HasMany
    {
        return $this->hasMany(VehicleCarteGrise::class)->orderByDesc('issued_at');
    }

    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class);
    }

    public function sinistres(): HasMany
    {
        return $this->hasMany(Sinistre::class);
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(VehicleSchedule::class);
    }

    public function mileageLogs(): HasMany
    {
        return $this->hasMany(VehicleMileageLog::class)->orderByDesc('recorded_at')->orderByDesc('id');
    }

    public function scopeAutomobiles(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('category')->orWhere('category', '!=', self::CATEGORY_MOTO);
        });
    }

    public function scopeMotorcycles(Builder $query): Builder
    {
        return $query->where('category', self::CATEGORY_MOTO);
    }

    /** The current odometer is the newest valid reading, not the highest value ever entered. */
    public function currentMileage(): int
    {
        return (int) ($this->mileageLogs()->value('mileage') ?? $this->mileage ?? 0);
    }

    /**
     * Enregistre un relevé de kilométrage dans la fiche de vie du véhicule.
     * Refuses readings that break the chronological odometer history, then mirrors
     * the latest valid reading on vehicles.mileage for existing displays/exports.
     */
    public function logMileage(int $mileage, string $source, ?int $sourceId = null, ?int $recordedBy = null, ?\Carbon\Carbon $recordedAt = null): void
    {
        if ($mileage < 0) {
            throw new InvalidArgumentException('Le kilométrage ne peut pas être négatif.');
        }

        $recordedAt ??= now();
        $sameSource = $sourceId === null
            ? null
            : $this->mileageLogs()->where('source', $source)->where('source_id', $sourceId)->first();

        $history = $this->mileageLogs()
            ->when($sameSource, fn (Builder $query) => $query->whereKeyNot($sameSource->id));

        $previous = (clone $history)
            ->where('recorded_at', '<=', $recordedAt)
            ->orderByDesc('recorded_at')->orderByDesc('id')->first();
        $next = (clone $history)
            ->where('recorded_at', '>', $recordedAt)
            ->orderBy('recorded_at')->orderBy('id')->first();

        if (($previous && $mileage < $previous->mileage) || ($next && $mileage > $next->mileage)) {
            throw new InvalidArgumentException('Le relevé est incohérent avec les relevés kilométriques existants.');
        }

        $attributes = [
            'mileage' => $mileage,
            'source' => $source,
            'source_id' => $sourceId,
            'recorded_at' => $recordedAt,
            'recorded_by' => $recordedBy,
        ];

        if ($sourceId !== null) {
            $this->mileageLogs()->updateOrCreate(
                ['source' => $source, 'source_id' => $sourceId],
                $attributes
            );
        } else {
            $this->mileageLogs()->create($attributes);
        }

        $this->update(['mileage' => $this->currentMileage()]);
    }

    /** Calcule la valeur vénale par amortissement linéaire (sur 8 ans par défaut). */
    public function computeVenalValue(): ?float
    {
        if (! $this->purchase_price || ! $this->purchase_date) {
            return null;
        }
        $years = $this->purchase_date->diffInYears(now());
        if ($years >= self::VENAL_DEPRECIATION_YEARS) {
            return 0.0;
        }
        $remaining = 1 - ($years / self::VENAL_DEPRECIATION_YEARS);

        return round((float) $this->purchase_price * $remaining, 2);
    }

    /** Met à jour venal_value avec le calcul automatique. */
    public function updateVenalValue(): void
    {
        $value = $this->computeVenalValue();
        if ($value !== null) {
            $this->update(['venal_value' => $value]);
        }
    }

    /** Calcule l'année de mise à la réforme recommandée. */
    public function getReformYearAttribute(): ?int
    {
        if (! $this->purchase_date) {
            return null;
        }

        return (int) $this->purchase_date->format('Y') + self::REFORM_YEARS;
    }

    /** Vérifie si le véhicule est proche de la réforme (dans 2 ans). */
    public function isNearReform(): bool
    {
        if (! $this->purchase_date) {
            return false;
        }
        $reformDate = $this->purchase_date->copy()->addYears(self::REFORM_YEARS);
        $warningDate = $reformDate->copy()->subYears(2);

        return now()->greaterThanOrEqualTo($warningDate);
    }

    /** Vérifie si le véhicule devrait être en réforme. */
    public function shouldBeReformed(): bool
    {
        if (! $this->purchase_date) {
            return false;
        }
        $reformDate = $this->purchase_date->copy()->addYears(self::REFORM_YEARS);

        return now()->greaterThanOrEqualTo($reformDate);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_AVAILABLE => 'Disponible',
            self::STATUS_IN_USE => 'En déplacement',
            self::STATUS_REPAIR => 'En réparation',
            self::STATUS_OUT_OF_SERVICE => 'Hors service',
            default => $this->status,
        };
    }

    protected static function booted(): void
    {
        static::bootAuditable();
        static::saving(function (self $vehicle) {
            if ($vehicle->isDirty(['purchase_date', 'purchase_price']) && $vehicle->purchase_price && $vehicle->purchase_date) {
                $vehicle->venal_value = $vehicle->computeVenalValue();
            }
        });
        static::created(function (self $vehicle): void {
            $isMoto = $vehicle->category === self::CATEGORY_MOTO;
            app(\App\Services\FleetNotificationService::class)->notify('vehicle-created-'.$vehicle->id, ($isMoto ? 'Nouvelle moto enregistrée : ' : 'Nouveau véhicule enregistré : ').$vehicle->registration, route($isMoto ? 'motorcycles.index' : 'vehicles.index'), 'success');
        });
        static::updated(function (self $vehicle): void {
            if ($vehicle->wasChanged('status')) {
                app(\App\Services\FleetNotificationService::class)->notify('vehicle-status-'.$vehicle->id.'-'.$vehicle->updated_at?->timestamp, 'Statut modifié pour '.$vehicle->registration.' : '.$vehicle->status_label, route('vehicles.index', ['status_filter' => $vehicle->status]), 'info');
            }
        });
    }

    public function inspections(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VehicleInspection::class)->orderByDesc('inspected_at');
    }

    public function latestInspection(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(VehicleInspection::class)->latestOfMany('inspected_at');
    }

    public function reform(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(VehicleReform::class);
    }
}
