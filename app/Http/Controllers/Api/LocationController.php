<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LocationController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Location::class);

        return LocationResource::collection(Location::orderBy('name')->paginate($request->integer('per_page', 50)));
    }

    public function store(LocationRequest $request): JsonResponse
    {
        Gate::authorize('create', Location::class);
        $location = Location::create($request->validated());
        $this->audit->log('location.created', $location, null, $location->only(['name', 'code']));

        return (new LocationResource($location))->response()->setStatusCode(201);
    }

    public function show(Location $location): LocationResource
    {
        Gate::authorize('view', $location);

        return new LocationResource($location);
    }

    public function update(LocationRequest $request, Location $location): LocationResource
    {
        $location->update($request->validated());
        $this->audit->log('location.updated', $location, null, $location->only(['name', 'code', 'latitude', 'longitude']));

        return new LocationResource($location);
    }

    public function destroy(Location $location): JsonResponse
    {
        Gate::authorize('delete', $location);
        $used = \App\Models\Shipment::withTrashed()->where('origin_id', $location->id)->orWhere('destination_id', $location->id)->exists();
        if ($used) {
            throw new BusinessRuleException('This location is used by shipments and cannot be deleted.', 'resource_in_use');
        }
        $this->audit->log('location.deleted', $location, $location->only(['name', 'code']), null);
        $location->delete();

        return response()->json(['message' => 'Location deleted.']);
    }
}
