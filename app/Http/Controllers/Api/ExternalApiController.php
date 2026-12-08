<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Thin HTTP layer for the external integrations (geocoding + weather). */
class ExternalApiController extends Controller
{
    public function geocode(Request $request, GeocodingService $geocoding): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:150']]);

        $result = $geocoding->search($data['q']);

        // Upstream problems are reported as 502/504-like conditions, never as stack traces.
        return response()->json($result, $result['ok'] ? 200 : 502);
    }

    public function weather(Shipment $shipment, WeatherService $weather): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $event = $shipment->currentLocationEvent();
        if (! $event) {
            return response()->json([
                'ok' => false, 'data' => null,
                'error' => 'No tracking location is available for this shipment yet.',
                'disclaimer' => $this->disclaimer(),
            ], 200);
        }

        $result = $weather->current($event->latitude, $event->longitude) + ['disclaimer' => $this->disclaimer()];
        $result['location'] = $event->location?->name;

        return response()->json($result, $result['ok'] ? 200 : 502);
    }

    private function disclaimer(): string
    {
        return 'Weather is contextual information only and is not a prediction or proof of delay.';
    }
}
