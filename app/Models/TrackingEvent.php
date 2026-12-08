<?php

namespace App\Models;

use App\Enums\EventType;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Tracking events are an immutable history: they can be inserted but never
 * updated or deleted through Eloquent (new events are appended instead).
 */
class TrackingEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type', 'status', 'is_exception', 'occurred_at',
        'location_id', 'latitude', 'longitude', 'description', 'created_by',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Tracking events are immutable.'));
        static::deleting(fn () => throw new LogicException('Tracking events cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            'event_type' => EventType::class,
            'status' => ShipmentStatus::class,
            'is_exception' => 'boolean',
            'occurred_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
