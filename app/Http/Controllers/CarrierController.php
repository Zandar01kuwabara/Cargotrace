<?php

namespace App\Http\Controllers;

use App\Enums\CarrierMode;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index()
    {
        Gate::authorize('viewAny', Carrier::class);

        return view('carriers.index', ['carriers' => Carrier::withCount('shipments')->orderBy('name')->paginate(15)]);
    }

    public function create()
    {
        Gate::authorize('create', Carrier::class);

        return view('carriers.form', ['carrier' => new Carrier(['is_active' => true]), 'modes' => CarrierMode::cases()]);
    }

    public function store(CarrierRequest $request): RedirectResponse
    {
        $carrier = Carrier::create($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $this->audit->log('carrier.created', $carrier, null, $carrier->only(['name', 'code']));

        return redirect()->route('carriers.index')->with('success', 'Carrier created.');
    }

    public function edit(Carrier $carrier)
    {
        Gate::authorize('update', $carrier);

        return view('carriers.form', ['carrier' => $carrier, 'modes' => CarrierMode::cases()]);
    }

    public function update(CarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        $carrier->update($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $this->audit->log('carrier.updated', $carrier, null, $carrier->only(['name', 'code', 'is_active']));

        return redirect()->route('carriers.index')->with('success', 'Carrier updated.');
    }

    public function destroy(Carrier $carrier): RedirectResponse
    {
        Gate::authorize('delete', $carrier);

        try {
            if ($carrier->shipments()->withTrashed()->exists()) {
                throw new BusinessRuleException('This carrier is used by shipments. Deactivate it instead.');
            }
        } catch (BusinessRuleException $e) {
            return back()->withErrors(['carrier' => $e->getMessage()]);
        }

        $this->audit->log('carrier.deleted', $carrier, $carrier->only(['name', 'code']), null);
        $carrier->delete();

        return redirect()->route('carriers.index')->with('success', 'Carrier deleted.');
    }
}
