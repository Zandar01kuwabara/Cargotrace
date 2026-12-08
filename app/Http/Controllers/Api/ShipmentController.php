<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function index(ShipmentFilterRequest $request)
    {
        Gate::authorize('viewAny', Shipment::class);

        $paginator = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->filter($request->validated())
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ShipmentResource::collection($paginator);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());

        return (new ShipmentResource($shipment->load(['customer', 'carrier', 'origin', 'destination', 'operator', 'items'])))
            ->response()->setStatusCode(201);
    }

    public function show(Shipment $shipment): ShipmentResource
    {
        Gate::authorize('view', $shipment);

        return new ShipmentResource($shipment->load(['customer', 'carrier', 'origin', 'destination', 'operator', 'items']));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        $shipment = $this->shipments->update($shipment, $request->validated(), $request->user());

        return new ShipmentResource($shipment->load(['customer', 'carrier', 'origin', 'destination', 'operator', 'items']));
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);
        $this->shipments->delete($shipment, $request->user());

        return response()->json(['message' => 'Shipment deleted.']);
    }

    public function reopen(Request $request, Shipment $shipment): ShipmentResource
    {
        Gate::authorize('reopen', $shipment);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->shipments->reopen($shipment, $request->user(), $data['reason']);

        return new ShipmentResource($shipment->refresh()->load(['customer', 'carrier', 'origin', 'destination']));
    }
}
