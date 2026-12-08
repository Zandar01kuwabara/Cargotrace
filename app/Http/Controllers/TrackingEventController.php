<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;

class TrackingEventController extends Controller
{
    public function store(StoreTrackingEventRequest $request, Shipment $shipment, TrackingService $tracking): RedirectResponse
    {
        try {
            $tracking->addEvent($shipment, $request->validated(), $request->user());
        } catch (BusinessRuleException $e) {
            return back()->withInput()->withErrors(['tracking' => $e->getMessage()]);
        }

        return back()->with('success', 'Tracking event added.');
    }
}
