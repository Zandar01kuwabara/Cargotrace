<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** All dashboard figures are computed from the database (no static numbers). */
class DashboardService
{
    /** @return array<string, mixed> */
    public function stats(User $user): array
    {
        $base = fn () => Shipment::query()->visibleTo($user);
        $exceptions = fn () => ShipmentException::query()
            ->whereHas('shipment', fn ($q) => $q->visibleTo($user));

        $total = $base()->count();
        $cancelled = $base()->where('status', ShipmentStatus::Cancelled)->count();
        $active = $total - $cancelled;
        $delivered = $base()->where('status', ShipmentStatus::Delivered)->count();
        $delayed = $base()->where('is_delayed', true)->count();
        $deliveredOnTime = $base()->where('status', ShipmentStatus::Delivered)->where('is_delayed', false)->count();
        $withException = $base()->whereHas('exceptions')->count();

        $byStatus = $base()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $statusSeries = collect(ShipmentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)]);

        $byCarrier = $base()
            ->join('carriers', 'carriers.id', '=', 'shipments.carrier_id')
            ->select('carriers.name', DB::raw('count(*) as total'))
            ->groupBy('carriers.name')->orderByDesc('total')->limit(8)->pluck('total', 'name');

        return [
            'totals' => [
                'total_shipments' => $total,
                'in_transit' => $base()->where('status', ShipmentStatus::InTransit)->count(),
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $exceptions()->where('status', '!=', ExceptionStatus::Resolved)->count(),
            ],
            'rates' => [
                'delay_rate' => $active > 0 ? round($delayed / $active * 100, 1) : 0.0,
                'exception_rate' => $active > 0 ? round($withException / $active * 100, 1) : 0.0,
                'on_time_delivery_rate' => $delivered > 0 ? round($deliveredOnTime / $delivered * 100, 1) : null,
            ],
            'kpis' => [
                'average_delay_hours' => round(((float) $base()->where('is_delayed', true)->avg('delay_minutes')) / 60, 1),
                'average_exception_resolution_hours' => round(((float) $exceptions()->whereNotNull('resolution_minutes')->avg('resolution_minutes')) / 60, 1),
            ],
            'by_status' => $statusSeries,
            'by_carrier' => $byCarrier,
            'recent_delayed' => $base()->where('is_delayed', true)->whereNotIn('status', [ShipmentStatus::Delivered, ShipmentStatus::Cancelled])
                ->with(['carrier', 'origin', 'destination'])->orderByDesc('delay_minutes')->limit(5)->get(),
            'open_exceptions' => $exceptions()->where('status', '!=', ExceptionStatus::Resolved)
                ->with('shipment')->orderByDesc('detected_at')->limit(5)->get(),
        ];
    }
}
