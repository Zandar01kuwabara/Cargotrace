@php
    $dt = fn ($v) => $v ? $v->copy()->utc()->format('Y-m-d\TH:i') : null;
    $items = old('items', $shipment->exists ? $shipment->items->map->only(['description', 'quantity', 'unit', 'weight_kg'])->all() : []);
@endphp
<x-errors />
<div class="grid gap-4 md:grid-cols-2">
    <x-select name="customer_id" label="Customer" required placeholder="Select customer"
        :options="$customers->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->company ? ' — '.$c->company : '')])->all()" :value="$shipment->customer_id" />
    <x-select name="carrier_id" label="Carrier" required placeholder="Select carrier" :options="$carriers->pluck('name', 'id')->all()" :value="$shipment->carrier_id" />
    <x-select name="origin_id" label="Origin" required placeholder="Select origin" :options="$locations->mapWithKeys(fn ($l) => [$l->id => $l->name.' ('.$l->code.')'])->all()" :value="$shipment->origin_id" />
    <x-select name="destination_id" label="Destination" required placeholder="Select destination" :options="$locations->mapWithKeys(fn ($l) => [$l->id => $l->name.' ('.$l->code.')'])->all()" :value="$shipment->destination_id" />
    <x-select name="cargo_type" label="Cargo type" required :options="collect($cargoTypes)->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()" :value="$shipment->cargo_type?->value" />
    <x-field name="reference_number" label="Customer reference no." :value="$shipment->reference_number" />
    <x-field name="weight_kg" label="Weight (kg)" type="number" step="0.01" min="0" required :value="$shipment->weight_kg" />
    <x-field name="volume_cbm" label="Volume (m³)" type="number" step="0.01" min="0" required :value="$shipment->volume_cbm ?? 0" />
    <x-field name="expected_departure_at" label="Expected departure (UTC)" type="datetime-local" required :value="$dt($shipment->expected_departure_at)" />
    <x-field name="expected_arrival_at" label="Expected arrival (UTC)" type="datetime-local" required :value="$dt($shipment->expected_arrival_at)" />
    <x-field name="estimated_arrival_at" label="Estimated arrival / ETA (UTC)" type="datetime-local" :value="$dt($shipment->estimated_arrival_at)" hint="Leave empty if no updated ETA is known yet. A later ETA than the expected arrival marks the shipment as delayed." />
    @if (auth()->user()->isAdmin())
        <x-select name="operator_id" label="Assigned operator" placeholder="— (creator) —" :options="$operators->pluck('name', 'id')->all()" :value="$shipment->operator_id" />
    @endif
    <div class="md:col-span-2">
        <label for="notes" class="label">Notes</label>
        <textarea id="notes" name="notes" rows="2" class="input">{{ old('notes', $shipment->notes) }}</textarea>
    </div>
</div>

<h2 class="card-title mt-6">Cargo items (optional)</h2>
<div id="item-rows" class="space-y-2">
    @foreach ($items as $i => $item)
        <div data-item-row class="grid grid-cols-12 gap-2">
            <input name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description" class="input col-span-12 sm:col-span-5">
            <input name="items[{{ $i }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" type="number" min="1" placeholder="Qty" class="input col-span-4 sm:col-span-2">
            <input name="items[{{ $i }}][unit]" value="{{ $item['unit'] ?? 'pcs' }}" placeholder="Unit" class="input col-span-4 sm:col-span-2">
            <input name="items[{{ $i }}][weight_kg]" value="{{ $item['weight_kg'] ?? 0 }}" type="number" step="0.01" min="0" placeholder="kg" class="input col-span-4 sm:col-span-2">
            <button type="button" data-remove-item class="btn-secondary btn-sm col-span-12 sm:col-span-1" aria-label="Remove item">✕</button>
        </div>
    @endforeach
</div>
<template id="item-template">
    <div data-item-row class="grid grid-cols-12 gap-2">
        <input name="items[__INDEX__][description]" placeholder="Description" class="input col-span-12 sm:col-span-5">
        <input name="items[__INDEX__][quantity]" value="1" type="number" min="1" class="input col-span-4 sm:col-span-2">
        <input name="items[__INDEX__][unit]" value="pcs" class="input col-span-4 sm:col-span-2">
        <input name="items[__INDEX__][weight_kg]" value="0" type="number" step="0.01" min="0" class="input col-span-4 sm:col-span-2">
        <button type="button" data-remove-item class="btn-secondary btn-sm col-span-12 sm:col-span-1" aria-label="Remove item">✕</button>
    </div>
</template>
<button type="button" id="add-item" class="btn-secondary btn-sm mt-2">+ Add item</button>
