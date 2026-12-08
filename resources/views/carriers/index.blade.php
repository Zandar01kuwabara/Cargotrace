@extends('layouts.app')
@section('title', 'Carriers')
@section('content')
    <div class="mb-5 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Carriers</h1>
        @can('create', App\Models\Carrier::class)<a href="{{ route('carriers.create') }}" class="btn-primary">+ New carrier</a>@endcan
    </div>
    <div class="card overflow-x-auto p-0">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Name</th><th class="th">Code</th><th class="th">Mode</th><th class="th">Contact</th><th class="th">Shipments</th><th class="th">Active</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($carriers as $c)
                <tr>
                    <td class="td font-medium">{{ $c->name }}</td><td class="td">{{ $c->code }}</td><td class="td">{{ $c->mode->label() }}</td>
                    <td class="td">{{ $c->contact_email }}</td><td class="td">{{ $c->shipments_count }}</td>
                    <td class="td"><x-badge :color="$c->is_active ? 'green' : 'zinc'">{{ $c->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                    <td class="td text-right">
                        @can('update', $c)<a href="{{ route('carriers.edit', $c) }}" class="btn-secondary btn-sm">Edit</a>@endcan
                        @can('delete', $c)<form method="POST" action="{{ route('carriers.destroy', $c) }}" class="inline" data-confirm="Delete this carrier?">@csrf @method('DELETE')<button class="btn-danger btn-sm">Delete</button></form>@endcan
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $carriers->links() }}</div>
@endsection
