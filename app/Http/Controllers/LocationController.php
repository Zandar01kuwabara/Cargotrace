<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class LocationController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index()
    {
        Gate::authorize('viewAny', Location::class);

        return view('locations.index', ['locations' => Location::orderBy('name')->paginate(15)]);
    }

    public function create()
    {
        Gate::authorize('create', Location::class);

        return view('locations.form', ['location' => new Location, 'types' => LocationType::cases()]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());
        $this->audit->log('location.created', $location, null, $location->only(['name', 'code']));

        return redirect()->route('locations.index')->with('success', 'Location created.');
    }

    public function edit(Location $location)
    {
        Gate::authorize('update', $location);

        return view('locations.form', ['location' => $location, 'types' => LocationType::cases()]);
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());
        $this->audit->log('location.updated', $location, null, $location->only(['name', 'code', 'latitude', 'longitude']));

        return redirect()->route('locations.index')->with('success', 'Location updated.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        Gate::authorize('delete', $location);

        $used = Shipment::withTrashed()->where('origin_id', $location->id)->orWhere('destination_id', $location->id)->exists();
        if ($used) {
            return back()->withErrors(['location' => 'This location is used by shipments and cannot be deleted.']);
        }

        $this->audit->log('location.deleted', $location, $location->only(['name', 'code']), null);
        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Location deleted.');
    }
}
