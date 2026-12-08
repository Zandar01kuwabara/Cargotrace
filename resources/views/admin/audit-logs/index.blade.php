@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
    <h1 class="mb-5 text-2xl font-bold">Audit log</h1>
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input name="action" value="{{ request('action') }}" placeholder="Action prefix, e.g. shipment." class="input w-64" aria-label="Action">
        <select name="entity_type" class="input w-auto" aria-label="Entity"><option value="">All entities</option>
            @foreach ($entityTypes as $t)<option value="{{ $t }}" @selected(request('entity_type') === $t)>{{ $t }}</option>@endforeach</select>
        <button class="btn-secondary">Filter</button>
    </form>
    <div class="card overflow-x-auto p-0">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">When (UTC)</th><th class="th">Actor</th><th class="th">Action</th><th class="th">Entity</th><th class="th">Changes</th><th class="th">IP</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($logs as $l)
                <tr>
                    <td class="td whitespace-nowrap">{{ $l->created_at->utc()->format('Y-m-d H:i:s') }}</td>
                    <td class="td">{{ $l->user?->name ?? 'system' }}</td>
                    <td class="td"><code class="text-xs">{{ $l->action }}</code></td>
                    <td class="td">{{ $l->entity_type }} #{{ $l->entity_id }}</td>
                    <td class="td max-w-md text-xs text-slate-500">
                        @if ($l->old_values)<div>old: {{ json_encode($l->old_values) }}</div>@endif
                        @if ($l->new_values)<div>new: {{ json_encode($l->new_values) }}</div>@endif
                    </td>
                    <td class="td text-xs">{{ $l->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="td py-10 text-center text-slate-500">No audit entries.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
