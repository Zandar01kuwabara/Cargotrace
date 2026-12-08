@extends('layouts.app')
@section('title', 'Settings')
@section('content')
    <h1 class="mb-5 text-2xl font-bold">Delay thresholds</h1>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="card max-w-xl space-y-4">
        @csrf @method('PUT')
        <p class="text-sm text-slate-600">A shipment is <strong>delayed</strong> when its ETA (or actual arrival) is later than the expected arrival. The delay duration is classified as:</p>
        <ul class="list-inside list-disc text-sm text-slate-600">
            <li><strong>LOW</strong>: up to the first threshold</li>
            <li><strong>MEDIUM</strong>: above the first, up to the second threshold</li>
            <li><strong>HIGH</strong>: above the second threshold</li>
        </ul>
        <x-field name="low_max_hours" label="LOW up to (hours)" type="number" step="0.5" min="0.5" required :value="$thresholds['low_max_hours']" />
        <x-field name="medium_max_hours" label="MEDIUM up to (hours)" type="number" step="0.5" min="1" required :value="$thresholds['medium_max_hours']" />
        <button class="btn-primary">Save &amp; re-evaluate active shipments</button>
    </form>
@endsection
