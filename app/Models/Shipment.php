<?php

namespace App\Models;

use App\Enums\CargoType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use Carbon\Carbon;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Mass-assignment whitelist. `status`, delay fields, actual_* timestamps,
     * created_by and shipment_number are controlled by services only.
     */
    protected $fillable = [
        'reference_number', 'customer_id', 'carrier_id', 'origin_id', 'destination_id',
        'operator_id', 'cargo_type', 'weight_kg', 'volume_cbm',
        'expected_departure_at', 'expected_arrival_at', 'estimated_arrival_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'cargo_type' => CargoType::class,
            'delay_severity' => Severity::class,
            'is_delayed' => 'boolean',
            'delay_minutes' => 'integer',
            'weight_kg' => 'float',
            'volume_cbm' => 'float',
            'expected_departure_at' => 'datetime',
            'expected_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'actual_departure_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
        ];
    }

    // ---- Relationships -------------------------------------------------

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->latest('detected_at');
    }

    // ---- Helpers -------------------------------------------------------

    /** Latest valid (geo-located) tracking event = current location of the shipment. */
    public function currentLocationEvent(): ?TrackingEvent
    {
        return $this->trackingEvents()->getQuery()
            ->reorder()
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->with('location')
            ->first();
    }

    public function latestEvent(): ?TrackingEvent
    {
        return $this->trackingEvents()->getQuery()->reorder()
            ->orderByDesc('occurred_at')->orderByDesc('id')->first();
    }

    /** Assigned operator, creator or admin can manage the shipment. */
    public function isManagedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator()
            && ($this->operator_id === $user->id || $this->created_by === $user->id);
    }

    // ---- Query scopes --------------------------------------------------

    /** Customers only see their own shipments; staff see all operational shipments. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isCustomer() ? $query->where('customer_id', $user->id) : $query;
    }

    /**
     * Search, filter and sort. All user-supplied values are bound parameters;
     * sort column/direction are whitelisted.
     *
     * @param  array<string, mixed>  $f
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $query
            ->when($f['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $w) => $w
                    ->where('shipment_number', 'like', $like)
                    ->orWhere('reference_number', 'like', $like));
            })
            ->when($f['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($f['carrier_id'] ?? null, fn (Builder $q, $v) => $q->where('carrier_id', $v))
            ->when($f['origin_id'] ?? null, fn (Builder $q, $v) => $q->where('origin_id', $v))
            ->when($f['destination_id'] ?? null, fn (Builder $q, $v) => $q->where('destination_id', $v))
            ->when($f['date_from'] ?? null, fn (Builder $q, $v) => $q->where('expected_departure_at', '>=', Carbon::parse($v)->startOfDay()))
            ->when($f['date_to'] ?? null, fn (Builder $q, $v) => $q->where('expected_departure_at', '<=', Carbon::parse($v)->endOfDay()));

        if (($f['delay'] ?? null) === 'delayed') {
            $query->where('is_delayed', true);
        } elseif (($f['delay'] ?? null) === 'on_time') {
            $query->where('is_delayed', false);
        }

        $sortable = ['shipment_number', 'status', 'expected_departure_at', 'expected_arrival_at', 'created_at', 'delay_minutes'];
        $sort = in_array($f['sort'] ?? null, $sortable, true) ? $f['sort'] : 'created_at';
        $direction = ($f['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $direction)->orderBy('id', 'desc');
    }
}
