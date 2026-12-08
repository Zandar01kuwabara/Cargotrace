@extends('layouts.app')
@section('title', 'Shipments')
@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Shipments</h1>
        @can('create', App\Models\Shipment::class)
            <a href="{{ route('shipments.create') }}" class="btn-primary">+ New shipment</a>
        @endcan
    </div>

    <form method="GET" class="card mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="Search and filter">
        <div class="lg:col-span-2"><label class="label" for="q">Search (shipment / reference no.)</label>
            <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="CT-… or PO-…"></div>
        <x-select name="status" label="Status" placeholder="All" :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" :value="$filters['status'] ?? null" />
        <x-select name="delay" label="Delay" placeholder="All" :options="['delayed' => 'Delayed', 'on_time' => 'On time']" :value="$filters['delay'] ?? null" />
        <x-select name="carrier_id" label="Carrier" placeholder="All" :options="$carriers->pluck('name', 'id')->all()" :value="$filters['carrier_id'] ?? null" />
        <x-select name="origin_id" label="Origin" placeholder="All" :options="$locations->mapWithKeys(fn ($l) => [$l->id => $l->name])->all()" :value="$filters['origin_id'] ?? null" />
        <x-select name="destination_id" label="Destination" placeholder="All" :options="$locations->mapWithKeys(fn ($l) => [$l->id => $l->name])->all()" :value="$filters['destination_id'] ?? null" />
        <div class="grid grid-cols-2 gap-2">
            <x-field name="date_from" label="Departure from" type="date" :value="$filters['date_from'] ?? null" />
            <x-field name="date_to" label="to" type="date" :value="$filters['date_to'] ?? null" />
        </div>
        <x-select name="sort" label="Sort by" :options="['created_at' => 'Created', 'shipment_number' => 'Shipment no.', 'expected_departure_at' => 'Departure', 'expected_arrival_at' => 'Expected arrival', 'delay_minutes' => 'Delay', 'status' => 'Status']" :value="$filters['sort'] ?? 'created_at'" />
        <x-select name="direction" label="Direction" :options="['desc' => 'Descending', 'asc' => 'Ascending']" :value="$filters['direction'] ?? 'desc'" />
        <div class="flex items-end gap-2 lg:col-span-2">
            <button class="btn-primary">Apply</button>
            <a href="{{ route('shipments.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    <div class="card overflow-x-auto p-0">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr>
                <th class="th">Shipment</th><th class="th">Route</th><th class="th">Carrier</th><th class="th">Customer</th>
                <th class="th">Status</th><th class="th">Expected arrival</th><th class="th">Delay</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($shipments as $s)
                <tr class="hover:bg-slate-50">
                    <td class="td"><a class="font-medium text-indigo-600 hover:underline" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a>
                        @if ($s->reference_number)<span class="block text-xs text-slate-400">{{ $s->reference_number }}</span>@endif</td>
                    <td class="td">{{ $s->origin->code }} → {{ $s->destination->code }}</td>
                    <td class="td">{{ $s->carrier->name }}</td>
                    <td class="td">{{ $s->customer->name }}</td>
                    <td class="td"><x-status :status="$s->status" /></td>
                    <td class="td"><x-dt :value="$s->estimated_arrival_at ?? $s->expected_arrival_at" /></td>
                    <td class="td"><x-delay :shipment="$s" /></td>
                </tr>
            @empty
                <tr><td colspan="7" class="td py-10 text-center text-slate-500">No shipments match your filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $shipments->links() }}</div>
@endsection
