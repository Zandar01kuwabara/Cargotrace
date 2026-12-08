<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShipmentExceptionController extends Controller
{
    public function __construct(private readonly ExceptionService $exceptions) {}

    public function index(Request $request)
    {
        $query = ShipmentException::query()
            ->whereHas('shipment', fn ($q) => $q->visibleTo($request->user()))
            ->with('shipment')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest('detected_at');

        return view('exceptions.index', [
            'exceptions' => $query->paginate(15)->withQueryString(),
            'statuses' => ExceptionStatus::cases(),
            'status' => $request->query('status'),
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        try {
            $this->exceptions->report($shipment, $request->validated(), $request->user());
        } catch (BusinessRuleException $e) {
            return back()->withInput()->withErrors(['exception' => $e->getMessage()]);
        }

        return back()->with('success', 'Exception reported.');
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        try {
            $this->exceptions->update($exception, $request->validated(), $request->user());
        } catch (BusinessRuleException $e) {
            return back()->withInput()->withErrors(['exception_update' => $e->getMessage()]);
        }

        return back()->with('success', 'Exception updated.');
    }
}
