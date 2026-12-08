@extends('layouts.app')
@section('title', 'Exceptions')
@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Exceptions</h1>
        <form method="GET" class="flex items-center gap-2">
            <select name="status" class="input w-auto" aria-label="Filter by status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>@endforeach
            </select>
        </form>
    </div>
    <div class="card overflow-x-auto p-0">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Shipment</th><th class="th">Type</th><th class="th">Severity</th><th class="th">Status</th><th class="th">Detected (UTC)</th><th class="th">Description</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($exceptions as $e)
                <tr class="hover:bg-slate-50">
                    <td class="td"><a class="font-medium text-indigo-600 hover:underline" href="{{ route('shipments.show', $e->shipment_id) }}">{{ $e->shipment->shipment_number }}</a></td>
                    <td class="td">{{ $e->type->label() }}</td>
                    <td class="td"><x-badge :color="$e->severity->color()">{{ $e->severity->label() }}</x-badge></td>
                    <td class="td"><x-badge :color="$e->isResolved() ? 'green' : 'red'">{{ $e->status->label() }}</x-badge></td>
                    <td class="td"><x-dt :value="$e->detected_at" /></td>
                    <td class="td max-w-xs truncate" title="{{ $e->description }}">{{ $e->description }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="td py-10 text-center text-slate-500">No exceptions found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $exceptions->links() }}</div>
@endsection
