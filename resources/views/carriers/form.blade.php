@extends('layouts.app')
@section('title', $carrier->exists ? 'Edit carrier' : 'New carrier')
@section('content')
    <h1 class="mb-5 text-2xl font-bold">{{ $carrier->exists ? 'Edit carrier' : 'New carrier' }}</h1>
    <form method="POST" action="{{ $carrier->exists ? route('carriers.update', $carrier) : route('carriers.store') }}" class="card grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf @if ($carrier->exists) @method('PUT') @endif
        <x-field name="name" label="Name" required :value="$carrier->name" class="sm:col-span-2" />
        <x-field name="code" label="Code" required maxlength="12" :value="$carrier->code" />
        <x-select name="mode" label="Mode" required :options="collect($modes)->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all()" :value="$carrier->mode?->value" />
        <x-field name="contact_email" label="Contact e-mail" type="email" :value="$carrier->contact_email" />
        <x-field name="contact_phone" label="Contact phone" :value="$carrier->contact_phone" />
        <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1" class="rounded" @checked(old('is_active', $carrier->is_active))> Active</label>
        <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">Save</button><a href="{{ route('carriers.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
@endsection
