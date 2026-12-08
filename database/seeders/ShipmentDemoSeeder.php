<?php

namespace Database\Seeders;

use App\Enums\EventType;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\ShipmentNotifier;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Builds a consistent demo data set THROUGH THE SERVICES, so every shipment obeys the
 * same business rules as real data (status transitions, event ordering, delay rule).
 *
 * Timeline of every shipment is derived from "days ago" values, so the data always
 * looks current whenever you run `php artisan migrate:fresh --seed`.
 */
class ShipmentDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Shipment::exists()) {
            return; // idempotent: never duplicates demo shipments
        }

        $notifier = app(ShipmentNotifier::class);
        $notifier->mute();

        $shipments = app(ShipmentService::class);
        $tracking = app(TrackingService::class);
        $exceptions = app(ExceptionService::class);

        $now = now();
        $ops = [User::where('email', 'operator1@cargotrace.test')->first(), User::where('email', 'operator2@cargotrace.test')->first()];
        $customers = User::where('role', 'customer')->orderBy('id')->get();
        $carriers = Carrier::pluck('id', 'code');
        $loc = Location::pluck('id', 'code');
        $locById = Location::all()->keyBy('code');

        $east = ['IDJKT', 'SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'];

        // key, customer idx, carrier, route (first = origin, last = destination), created days ago, transit days,
        // departure hours after creation, in-transit lag hours, delay shift (h), exceptions, items
        $specs = [
            ['0001', 0, 'NOL', ['IDJKT', 'SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'], 40, 28, 36, 8, 0, [], [['Laptops', 400, 'pcs', 1200]]],
            ['0002', 1, 'STC', ['SGSIN', 'LKCMB', 'AEJEA', 'EGPSD', 'DEHAM'], 45, 30, 36, 8, 5, [], [['Printers', 250, 'pcs', 2500]]],
            ['0003', 0, 'MRF', ['MYPKG', 'LKCMB', 'EGPSD', 'GBFXT'], 50, 30, 36, 8, 30, [['CUSTOMS_HOLD', 'HIGH', 1, 'Customs inspection ordered for documentation mismatch.', 20]], [['Spare parts', 120, 'crates', 6400]]],
            ['0004', 1, 'NOL', ['THLCH', 'SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'], 38, 27, 36, 8, -4, [], []],
            ['0005', 0, 'NOL', ['IDJKT', 'SGSIN', 'LKCMB', 'AEJEA', 'EGPSD', 'DEHAM'], 24, 28, 36, 8, 10, [['CUSTOMS_HOLD', 'MEDIUM', 1, 'Container selected for customs document review.', null]], [['Consumer electronics', 600, 'pcs', 7800]]],
            ['0006', 1, 'STC', ['SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'], 20, 26, 36, 8, 3, [], [['Machinery parts', 40, 'crates', 9000]]],
            ['0007', 0, 'MRF', ['VNSGN', 'SGSIN', 'LKCMB', 'EGPSD', 'ITGOA'], 26, 28, 36, 8, 40, [['PORT_CONGESTION', 'HIGH', 2, 'Berth waiting time of several days at the transhipment port.', 'investigating']], [['Garments', 5000, 'cartons', 11000]]],
            ['0008', 1, 'NOL', ['IDSUB', 'SGSIN', 'LKCMB', 'EGPSD', 'GBFXT'], 18, 25, 36, 8, 0, [['WEATHER_DELAY', 'LOW', 1, 'Severe weather outside the port; short sailing delay.', 6]], []],
            ['0009', 0, 'STC', ['IDJKT', 'SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'], 15, 29, 36, 8, 14, [['DOCUMENTATION_ISSUE', 'LOW', 0, 'Missing packing list on the bill of lading.', null]], [['Furniture', 90, 'pcs', 5400]]],
            ['0010', 2, 'MRF', ['SGSIN', 'AUSYD'], 9, 12, 36, 8, 2, [], [['Fresh fruit', 200, 'pallets', 4000]]],
            ['0011', 2, 'NOL', ['IDJKT', 'SGSIN', 'AUMEL'], 6, 14, 36, 8, 0, [], []],
            ['0012', 1, 'STC', ['SGSIN', 'NLRTM'], 2, 24, 30, 40, 0, [], [['Medical devices', 30, 'crates', 900]]],   // PICKED_UP
            ['0013', 0, 'NOL', ['IDJKT', 'DEHAM'], 1, 30, 60, 8, 0, [], []],                                              // BOOKED
            ['0014', 2, 'MRF', ['SGSIN', 'AUSYD'], 0.1, 12, 72, 8, 0, [], []],                                             // CREATED
        ];

        $made = [];
        foreach ($specs as $i => [$key, $ci, $carrier, $route, $daysAgo, $transit, $depH, $lag, $shift, $ex, $items]) {
            $created = $now->copy()->subMinutes((int) ($daysAgo * 1440));
            $operator = $ops[$i % 2];
            $dep = $created->copy()->addHours($depH);
            $expectedArrival = $dep->copy()->addDays($transit);

            $shipment = $shipments->create([
                'customer_id' => $customers[$ci]->id,
                'carrier_id' => $carriers[$carrier],
                'origin_id' => $loc[$route[0]],
                'destination_id' => $loc[end($route)],
                'cargo_type' => $items ? 'CONTAINER' : 'GENERAL',
                'weight_kg' => collect($items)->sum(fn ($it) => $it[3]) ?: 3500,
                'volume_cbm' => 28 + $i,
                'expected_departure_at' => $dep,
                'expected_arrival_at' => $expectedArrival,
                'reference_number' => 'PO-2026-'.str_pad((string) (100 + $i), 4, '0', STR_PAD_LEFT),
                'items' => collect($items)->map(fn ($it) => ['description' => $it[0], 'quantity' => $it[1], 'unit' => $it[2], 'weight_kg' => $it[3]])->all(),
            ], $operator, 'CT-DEMO-'.$key, $created);

            $at = fn (Carbon $t) => $t->lessThanOrEqualTo(now()->subMinutes(10));

            // BOOKED
            $t = $created->copy()->addHours(12);
            if ($at($t)) {
                $tracking->addEvent($shipment, ['event_type' => EventType::StatusChange, 'status' => 'BOOKED', 'occurred_at' => $t, 'location_id' => $loc[$route[0]], 'description' => 'Booking confirmed with carrier.'], $operator);
            }
            // cancelled demo shipment
            if ($key === '0011') {
                // (not cancelled; kept as normal in-transit shipment)
            }

            // PICKED_UP
            $t = $dep->copy()->addHours(2);
            if ($at($t)) {
                $tracking->addEvent($shipment, ['event_type' => EventType::StatusChange, 'status' => 'PICKED_UP', 'occurred_at' => $t, 'location_id' => $loc[$route[0]], 'description' => 'Cargo picked up and gated in at the origin terminal.'], $operator);
            }
            // IN_TRANSIT
            $transitStart = $dep->copy()->addHours($lag);
            $etaGiven = false;
            if ($at($transitStart)) {
                $tracking->addEvent($shipment, [
                    'event_type' => EventType::StatusChange, 'status' => 'IN_TRANSIT', 'occurred_at' => $transitStart,
                    'location_id' => $loc[$route[0]], 'description' => 'Vessel departed.',
                    'estimated_arrival_at' => $shift !== 0 ? $expectedArrival->copy()->addHours($shift) : null,
                ], $operator);
                $etaGiven = $shift !== 0;
            }

            // Checkpoints (intermediate ports), spaced evenly until arrival.
            $actualArrival = $expectedArrival->copy()->addHours($shift);
            $mid = array_slice($route, 1, -1);
            $span = max(1, $transitStart->diffInMinutes($actualArrival->copy()->subHours(6)));
            foreach ($mid as $n => $code) {
                $t = $transitStart->copy()->addMinutes((int) ($span * ($n + 1) / (count($mid) + 1)));
                if (! $at($t) || $shipment->refresh()->status->value !== 'IN_TRANSIT') {
                    break;
                }
                $tracking->addEvent($shipment, ['event_type' => EventType::Checkpoint, 'occurred_at' => $t, 'location_id' => $loc[$code], 'description' => "Arrived at {$locById[$code]->name}."], $operator);

                foreach ($ex as $e) {
                    if ($e[2] === $n + 1 || ($e[2] === 0 && $n === 0)) {
                        $this->seedException($exceptions, $shipment, $e, $t->copy()->addMinutes(10), $operator, $loc[$code]);
                    }
                }
            }

            // DELIVERED
            if ($at($actualArrival) && $shipment->refresh()->status->value === 'IN_TRANSIT') {
                $tracking->addEvent($shipment, ['event_type' => EventType::StatusChange, 'status' => 'DELIVERED', 'occurred_at' => $actualArrival, 'location_id' => $loc[end($route)], 'description' => 'Cargo delivered to consignee.'], $operator);
            }

            $made[$key] = $shipment;
        }

        // One cancelled shipment (cancelled before pickup).
        $cancel = $shipments->create([
            'customer_id' => $customers[1]->id, 'carrier_id' => $carriers['STC'],
            'origin_id' => $loc['SGSIN'], 'destination_id' => $loc['DEHAM'], 'cargo_type' => 'GENERAL',
            'weight_kg' => 1800, 'volume_cbm' => 9,
            'expected_departure_at' => $now->copy()->subDays(10), 'expected_arrival_at' => $now->copy()->addDays(20),
        ], $ops[0], 'CT-DEMO-0015', $now->copy()->subDays(12));
        $tracking->addEvent($cancel, ['event_type' => EventType::StatusChange, 'status' => 'BOOKED', 'occurred_at' => $now->copy()->subDays(12)->addHours(6), 'description' => 'Booking confirmed.'], $ops[0]);
        $tracking->addEvent($cancel, ['event_type' => EventType::StatusChange, 'status' => 'CANCELLED', 'occurred_at' => $now->copy()->subDays(11), 'description' => 'Cancelled at the customer\'s request.'], $ops[0]);

        // A few live actions with notifications enabled, so the in-app inbox has content.
        $notifier->mute(false);
        $s6 = $made['0006']->refresh();
        $exceptions->report($s6, [
            'type' => 'WEATHER_DELAY', 'severity' => 'LOW', 'detected_at' => now()->subMinutes(5),
            'description' => 'Strong winds at the Suez anchorage; short waiting time expected.',
        ], $s6->operator);
        $s7 = $made['0007']->refresh();
        $notifier->delayDetected($s7, app(\App\Services\EtaService::class)->evaluate($s7));
    }

    /** @param array{0: string, 1: string, 2: int, 3: string, 4: int|string|null} $e */
    private function seedException(ExceptionService $service, Shipment $shipment, array $e, Carbon $detectedAt, User $operator, int $locationId): void
    {
        $exception = $service->report($shipment, [
            'type' => $e[0], 'severity' => $e[1], 'description' => $e[3], 'detected_at' => $detectedAt, 'location_id' => $locationId,
        ], $operator);

        if ($e[4] === 'investigating') {
            $service->update($exception, ['status' => 'INVESTIGATING'], $operator);
        } elseif (is_int($e[4])) {
            $service->update($exception, ['status' => 'RESOLVED', 'resolution_notes' => 'Cleared after inspection / rescheduling.'], $operator);
            // Backdate resolution so KPIs (resolution time) look realistic in the demo data.
            $exception->forceFill([
                'resolved_at' => $detectedAt->copy()->addHours($e[4]),
                'resolution_minutes' => $e[4] * 60,
            ])->save();
        }
    }
}
