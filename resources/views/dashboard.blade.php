@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <h1 class="mb-5 text-2xl font-bold">Dashboard</h1>

    <section class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5" aria-label="Totals">
        @foreach ([
            ['Total shipments', $stats['totals']['total_shipments'], 'text-slate-900'],
            ['In transit', $stats['totals']['in_transit'], 'text-blue-600'],
            ['Delivered', $stats['totals']['delivered'], 'text-emerald-600'],
            ['Delayed', $stats['totals']['delayed'], 'text-orange-600'],
            ['Open exceptions', $stats['totals']['open_exceptions'], 'text-red-600'],
        ] as [$label, $value, $color])
            <div class="card"><p class="text-xs font-medium uppercase text-slate-500">{{ $label }}</p><p class="mt-1 text-3xl font-bold {{ $color }}">{{ $value }}</p></div>
        @endforeach
    </section>

    <section class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5" aria-label="KPIs">
        <div class="card"><p class="text-xs uppercase text-slate-500">Delay rate</p><p class="text-2xl font-semibold">{{ $stats['rates']['delay_rate'] }}%</p></div>
        <div class="card"><p class="text-xs uppercase text-slate-500">Exception rate</p><p class="text-2xl font-semibold">{{ $stats['rates']['exception_rate'] }}%</p></div>
        <div class="card"><p class="text-xs uppercase text-slate-500">On-time delivery rate</p><p class="text-2xl font-semibold">{{ $stats['rates']['on_time_delivery_rate'] !== null ? $stats['rates']['on_time_delivery_rate'].'%' : 'n/a' }}</p></div>
        <div class="card"><p class="text-xs uppercase text-slate-500">Avg delay duration</p><p class="text-2xl font-semibold">{{ $stats['kpis']['average_delay_hours'] }} h</p></div>
        <div class="card"><p class="text-xs uppercase text-slate-500">Avg exception resolution</p><p class="text-2xl font-semibold">{{ $stats['kpis']['average_exception_resolution_hours'] }} h</p></div>
    </section>

    <section id="dashboard-charts" class="mb-6 grid gap-4 lg:grid-cols-2">
        <div class="card"><h2 class="card-title">Shipments by status</h2><div class="h-64"><canvas id="chart-status" aria-label="Shipments by status" role="img"></canvas></div></div>
        <div class="card"><h2 class="card-title">Shipments by carrier</h2><div class="h-64"><canvas id="chart-carrier" aria-label="Shipments by carrier" role="img"></canvas></div></div>
        <p id="charts-error" class="hidden text-sm text-red-600 lg:col-span-2"></p>
    </section>

    <section class="grid gap-4 lg:grid-cols-2">
        <div class="card">
            <h2 class="card-title">Most delayed active shipments</h2>
            @forelse ($stats['recent_delayed'] as $s)
                <a href="{{ route('shipments.show', $s) }}" class="flex items-center justify-between border-b border-slate-100 py-2 last:border-0 hover:bg-slate-50">
                    <span><span class="font-medium">{{ $s->shipment_number }}</span>
                        <span class="block text-xs text-slate-500">{{ $s->origin->code }} → {{ $s->destination->code }} · {{ $s->carrier->name }}</span></span>
                    <x-delay :shipment="$s" />
                </a>
            @empty
                <p class="text-sm text-slate-500">No delayed shipments. 🎉</p>
            @endforelse
        </div>
        <div class="card">
            <h2 class="card-title">Open exceptions</h2>
            @forelse ($stats['open_exceptions'] as $e)
                <a href="{{ route('shipments.show', $e->shipment_id) }}" class="flex items-center justify-between border-b border-slate-100 py-2 last:border-0 hover:bg-slate-50">
                    <span><span class="font-medium">{{ $e->type->label() }}</span>
                        <span class="block text-xs text-slate-500">{{ $e->shipment->shipment_number }} · <x-dt :value="$e->detected_at" /></span></span>
                    <x-badge :color="$e->severity->color()">{{ $e->severity->label() }}</x-badge>
                </a>
            @empty
                <p class="text-sm text-slate-500">No open exceptions.</p>
            @endforelse
        </div>
    </section>
@endsection
