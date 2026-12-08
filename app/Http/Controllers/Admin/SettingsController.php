<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\Shipment;
use App\Services\AuditLogger;
use App\Services\EtaService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit(SettingsService $settings)
    {
        return view('admin.settings', ['thresholds' => $settings->delayThresholds()]);
    }

    public function update(SettingsRequest $request, SettingsService $settings, AuditLogger $audit, EtaService $eta): RedirectResponse
    {
        $old = $settings->delayThresholds();
        $settings->set('delay.low_max_hours', $request->validated('low_max_hours'));
        $settings->set('delay.medium_max_hours', $request->validated('medium_max_hours'));

        // Re-evaluate open shipments so the stored delay severity follows the new thresholds.
        Shipment::query()->whereNotIn('status', ['DELIVERED', 'CANCELLED'])->chunkById(200, function ($chunk) use ($eta) {
            $chunk->each(fn (Shipment $s) => $eta->refresh($s));
        });

        $audit->log('settings.updated', new \App\Models\Setting(['key' => 'delay']), $old, $request->safe()->only(['low_max_hours', 'medium_max_hours']));

        return back()->with('success', 'Delay thresholds saved and active shipments re-evaluated.');
    }
}
