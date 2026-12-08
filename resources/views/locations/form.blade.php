@extends('layouts.app')
@section('title', $location->exists ? 'Edit location' : 'New location')
@section('content')
    <h1 class="mb-5 text-2xl font-bold">{{ $location->exists ? 'Edit location' : 'New location' }}</h1>
    <form method="POST" action="{{ $location->exists ? route('locations.update', $location) : route('locations.store') }}" class="card grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf @if ($location->exists) @method('PUT') @endif
        <x-field name="name" label="Name" required :value="$location->name" class="sm:col-span-2" />
        <x-field name="code" label="Code (e.g. UN/LOCODE)" required maxlength="12" :value="$location->code" />
        <x-select name="type" label="Type" required :options="collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" :value="$location->type?->value" />
        <x-field name="city" label="City" :value="$location->city" />
        <x-field name="country" label="Country (ISO-2)" required maxlength="2" :value="$location->country" />
        <x-field name="latitude" label="Latitude" type="number" step="any" required :value="$location->latitude" />
        <x-field name="longitude" label="Longitude" type="number" step="any" required :value="$location->longitude" />
        <div class="sm:col-span-2">
            <button type="button" id="geocode-btn" class="btn-secondary btn-sm">Look up coordinates (OpenStreetMap Nominatim)</button>
            <div id="geocode-results" class="mt-2 space-y-1" aria-live="polite"></div>
        </div>
        <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">Save</button><a href="{{ route('locations.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
@endsection
