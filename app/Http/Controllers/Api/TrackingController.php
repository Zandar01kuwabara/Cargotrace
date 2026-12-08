<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Resources\LocationResource;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function __construct(private readonly TrackingService $tracking, private readonly EtaService $eta) {}

    /** Chronological timeline + map data (origin, destination, current location). */
    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['origin', 'destination']);
        $events = $shipment->trackingEvents()->with(['location', 'creator'])->get();
        $current = $shipment->currentLocationEvent();

        return response()->json([
            'data' => TrackingEventResource::collection($events),
            'meta' => [
                'shipment' => [
                    'id' => $shipment->id,
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $shipment->status->value,
                    'origin' => new LocationResource($shipment->origin),
                    'destination' => new LocationResource($shipment->destination),
                ],
                'current_location' => $current ? new TrackingEventResource($current) : null,
                'delay_evaluation' => $this->eta->evaluate($shipment)->toArray(),
            ],
        ]);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        $event = $this->tracking->addEvent($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event))->response()->setStatusCode(201);
    }
}
