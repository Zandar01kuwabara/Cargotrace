@extends('layouts.app')
@section('title', $user->exists ? 'Edit user' : 'New user')
@section('content')
    <h1 class="mb-5 text-2xl font-bold">{{ $user->exists ? 'Edit user' : 'New user' }}</h1>
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf @if ($user->exists) @method('PUT') @endif
        <x-field name="name" label="Name" required :value="$user->name" />
        <x-field name="email" label="E-mail" type="email" required :value="$user->email" />
        <x-select name="role" label="Role" required :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" :value="$user->role?->value ?? 'customer'" />
        <x-field name="company" label="Company" :value="$user->company" />
        <x-field name="phone" label="Phone" :value="$user->phone" />
        <x-field name="password" label="Password" type="password" :required="! $user->exists" :hint="$user->exists ? 'Leave empty to keep the current password.' : 'At least 8 characters.'" autocomplete="new-password" />
        <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1" class="rounded" @checked(old('is_active', $user->is_active))> Active (can sign in)</label>
        <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">Save</button><a href="{{ route('admin.users.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
@endsection
