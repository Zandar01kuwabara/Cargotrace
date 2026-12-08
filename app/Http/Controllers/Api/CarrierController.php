<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Carrier::class);

        return CarrierResource::collection(Carrier::orderBy('name')->paginate($request->integer('per_page', 25)));
    }

    public function store(CarrierRequest $request): JsonResponse
    {
        Gate::authorize('create', Carrier::class);
        $carrier = Carrier::create($request->validated());
        $this->audit->log('carrier.created', $carrier, null, $carrier->only(['name', 'code']));

        return (new CarrierResource($carrier))->response()->setStatusCode(201);
    }

    public function show(Carrier $carrier): CarrierResource
    {
        Gate::authorize('view', $carrier);

        return new CarrierResource($carrier);
    }

    public function update(CarrierRequest $request, Carrier $carrier): CarrierResource
    {
        $carrier->update($request->validated());
        $this->audit->log('carrier.updated', $carrier, null, $carrier->only(['name', 'code', 'is_active']));

        return new CarrierResource($carrier);
    }

    public function destroy(Carrier $carrier): JsonResponse
    {
        Gate::authorize('delete', $carrier);
        if ($carrier->shipments()->withTrashed()->exists()) {
            throw new BusinessRuleException('This carrier is used by shipments. Deactivate it instead.', 'resource_in_use');
        }
        $this->audit->log('carrier.deleted', $carrier, $carrier->only(['name', 'code']), null);
        $carrier->delete();

        return response()->json(['message' => 'Carrier deleted.']);
    }
}
