@extends('layouts.app')
@section('title', $shipment->shipment_number)
@section('content')
@php $user = auth()->user(); @endphp
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">{{ $shipment->shipment_number }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <x-status :status="$shipment->status" /> <x-delay :shipment="$shipment" />
                @if ($shipment->reference_number)<span>Ref. {{ $shipment->reference_number }}</span>@endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('update', $shipment)
                @unless ($shipment->status->isTerminal())<a href="{{ route('shipments.edit', $shipment) }}" class="btn-secondary">Edit</a>@endunless
            @endcan
            @can('delete', $shipment)
                @if (in_array($shipment->status->value, ['CREATED', 'CANCELLED']))
                    <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" data-confirm="Delete this shipment?">@csrf @method('DELETE')<button class="btn-danger">Delete</button></form>
                @endif
            @endcan
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="card lg:col-span-2" aria-label="Shipment details">
            <h2 class="card-title">Details</h2>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Route</dt><dd class="font-medium">{{ $shipment->origin->name }} ({{ $shipment->origin->code }}) → {{ $shipment->destination->name }} ({{ $shipment->destination->code }})</dd></div>
                <div><dt class="text-slate-500">Carrier</dt><dd class="font-medium">{{ $shipment->carrier->name }} · {{ $shipment->carrier->mode->label() }}</dd></div>
                <div><dt class="text-slate-500">Customer</dt><dd class="font-medium">{{ $shipment->customer->name }}</dd></div>
                <div><dt class="text-slate-500">Operator</dt><dd class="font-medium">{{ $shipment->operator?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Cargo</dt><dd class="font-medium">{{ $shipment->cargo_type->label() }} · {{ number_format($shipment->weight_kg, 2) }} kg · {{ number_format($shipment->volume_cbm, 2) }} m³</dd></div>
                <div><dt class="text-slate-500">Expected departure / arrival (UTC)</dt><dd class="font-medium"><x-dt :value="$shipment->expected_departure_at" /> → <x-dt :value="$shipment->expected_arrival_at" /></dd></div>
                <div><dt class="text-slate-500">Estimated arrival (ETA)</dt><dd class="font-medium"><x-dt :value="$shipment->estimated_arrival_at" /></dd></div>
                <div><dt class="text-slate-500">Actual departure / arrival</dt><dd class="font-medium"><x-dt :value="$shipment->actual_departure_at" /> → <x-dt :value="$shipment->actual_arrival_at" /></dd></div>
                <div><dt class="text-slate-500">Current location</dt><dd class="font-medium">{{ $current ? ($current->location?->name ?? $current->latitude.', '.$current->longitude).' ('.$current->occurred_at->utc()->format('Y-m-d H:i').' UTC)' : '—' }}</dd></div>
                @if ($shipment->notes)<div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd>{{ $shipment->notes }}</dd></div>@endif
            </dl>
            @if ($shipment->items->isNotEmpty())
                <h3 class="mt-4 text-sm font-semibold text-slate-600">Items</h3>
                <ul class="mt-1 list-inside list-disc text-sm">
                    @foreach ($shipment->items as $item)<li>{{ $item->description }} — {{ $item->quantity }} {{ $item->unit }} ({{ $item->weight_kg }} kg)</li>@endforeach
                </ul>
            @endif
        </section>

        <aside class="space-y-4">
            <section class="card" aria-label="Delay evaluation">
                <h2 class="card-title">ETA / delay evaluation</h2>
                <p class="text-sm {{ $delay->delayed ? 'text-orange-700' : 'text-emerald-700' }}">{{ $delay->reason }}</p>
            </section>
            <section class="card" id="weather-box" data-shipment-id="{{ $shipment->id }}" aria-label="Weather">
                <h2 class="card-title">Weather at current location</h2>
                <p data-weather-body class="text-sm text-slate-600">Loading…</p>
                <p class="mt-2 text-xs text-slate-400">Contextual information only — not a prediction or proof of delay.</p>
            </section>
            @if ($user->isAdmin() && $shipment->status->value === 'DELIVERED')
                <section class="card"><h2 class="card-title">Reopen (admin)</h2>
                    <form method="POST" action="{{ route('shipments.reopen', $shipment) }}" class="space-y-2" data-confirm="Reopen this delivered shipment?">@csrf
                        <input name="reason" class="input" placeholder="Mandatory reason" required minlength="5">
                        <button class="btn-secondary btn-sm">Reopen as IN_TRANSIT</button>
                    </form></section>
            @endif
        </aside>
    </div>

    <section class="card mt-4" aria-label="Map">
        <h2 class="card-title">Route &amp; tracking map</h2>
        <p id="map-status" class="mb-2 hidden rounded bg-amber-50 p-2 text-sm text-amber-700"></p>
        <div id="shipment-map" class="z-0 h-96 w-full rounded-lg" data-shipment-id="{{ $shipment->id }}"
             data-tile-url="{{ config('cargotrace.map.tile_url') }}" data-attribution="{{ config('cargotrace.map.attribution') }}"></div>
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="card" aria-label="Timeline">
            <h2 class="card-title">Tracking timeline</h2>
            <ol class="relative ml-2 space-y-4 border-l-2 border-slate-200 pl-5">
                @foreach ($events->reverse() as $ev)
                    <li class="relative">
                        <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full ring-4 ring-white {{ $ev->is_exception ? 'bg-red-500' : 'bg-indigo-500' }}"></span>
                        <p class="text-sm font-medium">{{ $ev->event_type->value === 'CHECKPOINT' ? 'Checkpoint' : ($ev->is_exception ? 'Exception' : $ev->status->label()) }}
                            @if ($ev->is_exception)<x-badge color="red">exception</x-badge>@endif</p>
                        <p class="text-xs text-slate-500"><x-dt :value="$ev->occurred_at" /> UTC @if ($ev->location) · {{ $ev->location->name }}@endif @if ($ev->creator) · {{ $ev->creator->name }}@endif</p>
                        @if ($ev->description)<p class="text-sm text-slate-600">{{ $ev->description }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="space-y-4">
            @if ($canManage)
                <section class="card" aria-label="Add tracking event">
                    <h2 class="card-title">Add tracking event</h2>
                    @if ($shipment->status->isTerminal())
                        <p class="text-sm text-slate-500">This shipment is {{ $shipment->status->label() }}; no more events can be added.</p>
                    @else
                        @error('tracking')<p class="error mb-2">{{ $message }}</p>@enderror
                        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="grid gap-3 sm:grid-cols-2">@csrf
                            <x-select name="event_type" label="Event type" required :options="['STATUS_CHANGE' => 'Status change', 'CHECKPOINT' => 'Checkpoint (location update)']" />
                            <div id="status-wrap"><x-select name="status" label="New status" :options="collect($allowedStatuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" placeholder="Select" /></div>
                            <x-field name="occurred_at" label="Occurred at (UTC)" type="datetime-local" required :value="now()->utc()->format('Y-m-d\TH:i')" />
                            <x-select name="location_id" label="Location" placeholder="—" :options="$locations->mapWithKeys(fn ($l) => [$l->id => $l->name])->all()" />
                            <x-field name="latitude" label="Latitude (optional)" type="number" step="any" />
                            <x-field name="longitude" label="Longitude (optional)" type="number" step="any" />
                            <x-field name="estimated_arrival_at" label="New ETA (UTC, optional)" type="datetime-local" class="sm:col-span-2" />
                            <div class="sm:col-span-2"><label class="label" for="description">Description</label><textarea id="description" name="description" rows="2" class="input"></textarea></div>
                            <div class="sm:col-span-2"><button class="btn-primary">Add event</button></div>
                        </form>
                    @endif
                </section>
            @endif

            <section class="card" aria-label="Exceptions">
                <h2 class="card-title">Exceptions</h2>
                @forelse ($shipment->exceptions as $ex)
                    <div class="mb-3 rounded-lg border border-slate-200 p-3 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <strong>{{ $ex->type->label() }}</strong>
                            <x-badge :color="$ex->severity->color()">{{ $ex->severity->label() }}</x-badge>
                            <x-badge :color="$ex->isResolved() ? 'green' : 'red'">{{ $ex->status->label() }}</x-badge>
                        </div>
                        <p class="mt-1">{{ $ex->description }}</p>
                        <p class="text-xs text-slate-500">Detected <x-dt :value="$ex->detected_at" /> UTC @if ($ex->resolved_at) · resolved <x-dt :value="$ex->resolved_at" /> UTC ({{ round($ex->resolution_minutes / 60, 1) }} h)@endif</p>
                        @if ($ex->resolution_notes)<p class="text-xs text-slate-600">Resolution: {{ $ex->resolution_notes }}</p>@endif
                        @if ($canManage && ! $ex->isResolved())
                            <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="mt-2 flex flex-wrap items-end gap-2">@csrf @method('PATCH')
                                <select name="status" class="input w-auto" aria-label="New status">
                                    @foreach ($ex->status->allowedTransitions() as $next)<option value="{{ $next->value }}">{{ $next->label() }}</option>@endforeach
                                </select>
                                <input name="resolution_notes" placeholder="Resolution notes (required to resolve)" class="input min-w-48 flex-1">
                                <button class="btn-secondary btn-sm">Update</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No exceptions recorded.</p>
                @endforelse
                @error('exception')<p class="error">{{ $message }}</p>@enderror
                @error('exception_update')<p class="error">{{ $message }}</p>@enderror

                @if ($canManage && $shipment->status->value !== 'CANCELLED')
                    <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="mt-3 grid gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2">@csrf
                        <x-select name="type" label="Report exception" required :options="collect($exceptionTypes)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" />
                        <x-select name="severity" label="Severity" required :options="collect($severities)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" />
                        <div class="sm:col-span-2"><label for="ex_description" class="label">Description <span class="text-red-500">*</span></label>
                            <textarea id="ex_description" name="description" rows="2" required class="input"></textarea></div>
                        <div class="sm:col-span-2"><button class="btn-danger btn-sm">Report exception</button></div>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
