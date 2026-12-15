<?php

namespace App\Models;

use App\Enums\EquipmentCondition;
use App\Enums\EquipmentPlace;
use App\Enums\EquipmentStatus;
use Carbon\CarbonImmutable;
use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A work equipment taken to the services, with the articles it includes (docs/reglas-de-negocio.md#equipos).
 *
 * @property string $name
 * @property string $description
 * @property EquipmentPlace $place
 * @property EquipmentCondition $condition
 * @property CarbonImmutable|null $purchased_on
 * @property string|null $calibration_path
 * @property bool $is_active
 * @property CarbonImmutable|null $reviewed_at The last time somebody looked for it and all of its articles.
 */
#[Fillable(['name', 'description', 'serial_number', 'brand', 'model', 'business_unit_id', 'place', 'case_business_unit_id', 'condition', 'purchased_on', 'supplier', 'calibration_path', 'comments', 'is_active', 'reviewed_at'])]
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    /** How often somebody has to look for each equipment. */
    public const int ReviewIntervalDays = 30;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'place' => EquipmentPlace::class,
            'condition' => EquipmentCondition::class,
            'purchased_on' => 'date',
            'is_active' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Whether it can be taken now. Load openLoan when listing several.
     */
    public function status(): EquipmentStatus
    {
        if ($this->openLoan !== null) {
            return EquipmentStatus::Out;
        }

        return $this->isUsable() ? EquipmentStatus::Available : EquipmentStatus::Unavailable;
    }

    /**
     * An inactive equipment, or one in poor condition or missing, cannot be asked for.
     */
    public function isUsable(): bool
    {
        return $this->is_active && $this->condition->isUsable();
    }

    /**
     * Whether deleting it would lose track of something: it has gone on a trip, had articles or been reviewed.
     */
    public function hasHistory(): bool
    {
        return $this->reviewed_at !== null
            || $this->loans()->exists()
            || $this->items()->withTrashed()->exists();
    }

    /**
     * The equipment that should be where it is kept and nobody has looked for in a while.
     *
     * @param  Builder<Equipment>  $query
     */
    public function scopeDueForReview(Builder $query): void
    {
        $limit = now()->subDays(self::ReviewIntervalDays);

        $query->where('is_active', true)
            ->where('condition', '!=', EquipmentCondition::Missing)
            ->whereDoesntHave('openLoan')
            ->where(fn (Builder $equipment) => $equipment
                ->where('reviewed_at', '<', $limit)
                ->orWhere(fn (Builder $neverReviewed) => $neverReviewed->whereNull('reviewed_at')->where('created_at', '<', $limit)));
    }

    /** @return HasMany<EquipmentItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(EquipmentItem::class);
    }

    /** @return HasMany<EquipmentLoan, $this> */
    public function loans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class);
    }

    /**
     * The trip it is out on, if any. There is at most one at a time.
     *
     * @return HasOne<EquipmentLoan, $this>
     */
    public function openLoan(): HasOne
    {
        return $this->hasOne(EquipmentLoan::class)->whereNotNull('handed_out_at')->whereNull('returned_at');
    }

    /**
     * The last trip it went on.
     *
     * @return HasOne<EquipmentLoan, $this>
     */
    public function lastLoan(): HasOne
    {
        return $this->hasOne(EquipmentLoan::class)->ofMany(
            ['handed_out_at' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->whereNotNull('handed_out_at'),
        );
    }

    /**
     * Its history and that of its articles.
     *
     * @return HasMany<EquipmentEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(EquipmentEvent::class);
    }

    /**
     * When it was left in the condition it is in.
     *
     * @return HasOne<EquipmentEvent, $this>
     */
    public function lastConditionEvent(): HasOne
    {
        return $this->hasOne(EquipmentEvent::class)->ofMany(
            ['id' => 'max'],
            fn (Builder $query) => $query->whereNull('equipment_item_id')->whereNotNull('condition'),
        );
    }

    /** @return BelongsTo<BusinessUnit, $this> */
    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    /** @return BelongsTo<BusinessUnit, $this> */
    public function caseBusinessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class, 'case_business_unit_id');
    }
}
