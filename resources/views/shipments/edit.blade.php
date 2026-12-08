@extends('layouts.app')
@section('title', 'Edit '.$shipment->shipment_number)
@section('content')
    <h1 class="mb-1 text-2xl font-bold">Edit {{ $shipment->shipment_number }}</h1>
    <p class="mb-5 text-sm text-slate-500">Status changes are made by adding tracking events on the shipment page.</p>
    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="card">
        @csrf @method('PUT')
        @include('shipments._form')
        <div class="mt-6 flex gap-2"><button class="btn-primary">Save changes</button><a href="{{ route('shipments.show', $shipment) }}" class="btn-secondary">Cancel</a></div>
    </form>
@endsection
