<?php

namespace App\Http\Controllers;

use App\Enums\CargoType;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments, private readonly EtaService $eta) {}

    public function index(ShipmentFilterRequest $request)
    {
        Gate::authorize('viewAny', Shipment::class);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->filter($request->validated())
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $request->validated(),
            'carriers' => Carrier::orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(['id', 'name', 'code']),
            'statuses' => ShipmentStatus::cases(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.create', $this->formData(new Shipment));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', "Shipment {$shipment->shipment_number} created.");
    }

    public function show(Request $request, Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'operator', 'items', 'exceptions.reporter', 'exceptions.resolver']);
        $events = $shipment->trackingEvents()->with(['location', 'creator'])->get();

        return view('shipments.show', [
            'shipment' => $shipment,
            'events' => $events,
            'current' => $shipment->currentLocationEvent(),
            'delay' => $this->eta->evaluate($shipment),
            'canManage' => $request->user()->can('manage', $shipment),
            'allowedStatuses' => $shipment->status->allowedTransitions(),
            'exceptionTypes' => ExceptionType::cases(),
            'severities' => Severity::cases(),
            'locations' => Location::orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function edit(Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        return view('shipments.edit', $this->formData($shipment->load('items')));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        try {
            $this->shipments->update($shipment, $request->validated(), $request->user());
        } catch (BusinessRuleException $e) {
            return back()->withInput()->withErrors(['shipment' => $e->getMessage()]);
        }

        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment updated.');
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        try {
            $this->shipments->delete($shipment, $request->user());
        } catch (BusinessRuleException $e) {
            return back()->withErrors(['shipment' => $e->getMessage()]);
        }

        return redirect()->route('shipments.index')->with('success', 'Shipment deleted.');
    }

    public function reopen(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('reopen', $shipment);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        try {
            $this->shipments->reopen($shipment, $request->user(), $data['reason']);
        } catch (BusinessRuleException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return back()->with('success', 'Shipment reopened.');
    }

    /** @return array<string, mixed> */
    private function formData(Shipment $shipment): array
    {
        return [
            'shipment' => $shipment,
            'customers' => User::where('role', 'customer')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'company']),
            'operators' => User::where('role', 'operator')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(['id', 'name', 'code']),
            'cargoTypes' => CargoType::cases(),
        ];
    }
}
