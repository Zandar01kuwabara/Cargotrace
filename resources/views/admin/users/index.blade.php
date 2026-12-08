@extends('layouts.app')
@section('title', 'Users')
@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Users</h1>
        <a href="{{ route('admin.users.create') }}" class="btn-primary">+ New user</a>
    </div>
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Search name or e-mail" class="input w-64" aria-label="Search">
        <select name="role" class="input w-auto" aria-label="Role"><option value="">All roles</option>
            @foreach ($roles as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select>
        <button class="btn-secondary">Filter</button>
    </form>
    <div class="card overflow-x-auto p-0">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Name</th><th class="th">E-mail</th><th class="th">Role</th><th class="th">Company</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($users as $u)
                <tr>
                    <td class="td font-medium">{{ $u->name }}</td><td class="td">{{ $u->email }}</td>
                    <td class="td"><x-badge :color="['admin' => 'indigo', 'operator' => 'sky', 'customer' => 'slate'][$u->role->value]">{{ $u->role->label() }}</x-badge></td>
                    <td class="td">{{ $u->company }}</td>
                    <td class="td"><x-badge :color="$u->is_active ? 'green' : 'zinc'">{{ $u->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                    <td class="td text-right">
                        <a href="{{ route('admin.users.edit', $u) }}" class="btn-secondary btn-sm">Edit</a>
                        @if (! $u->is(auth()->user()))
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" data-confirm="Delete this user?">@csrf @method('DELETE')<button class="btn-danger btn-sm">Delete</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
