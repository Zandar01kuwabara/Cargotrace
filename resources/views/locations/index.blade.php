@extends('layouts.app')
@section('title', 'Locations')
@section('content')
    <div class="mb-5 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Locations</h1>
        @can('create', App\Models\Location::class)<a href="{{ route('locations.create') }}" class="btn-primary">+ New location</a>@endcan
    </div>
    <div class="card overflow-x-auto p-0">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Name</th><th class="th">Code</th><th class="th">Type</th><th class="th">City</th><th class="th">Country</th><th class="th">Coordinates</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($locations as $l)
                <tr>
                    <td class="td font-medium">{{ $l->name }}</td><td class="td">{{ $l->code }}</td><td class="td">{{ $l->type->label() }}</td>
                    <td class="td">{{ $l->city }}</td><td class="td">{{ $l->country }}</td><td class="td">{{ $l->latitude }}, {{ $l->longitude }}</td>
                    <td class="td text-right">
                        @can('update', $l)<a href="{{ route('locations.edit', $l) }}" class="btn-secondary btn-sm">Edit</a>@endcan
                        @can('delete', $l)<form method="POST" action="{{ route('locations.destroy', $l) }}" class="inline" data-confirm="Delete this location?">@csrf @method('DELETE')<button class="btn-danger btn-sm">Delete</button></form>@endcan
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $locations->links() }}</div>
@endsection
