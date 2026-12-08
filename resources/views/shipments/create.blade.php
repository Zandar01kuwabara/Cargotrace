@extends('layouts.app')
@section('title', 'New shipment')
@section('content')
    <h1 class="mb-5 text-2xl font-bold">New shipment</h1>
    <form method="POST" action="{{ route('shipments.store') }}" class="card">
        @csrf
        @include('shipments._form')
        <div class="mt-6 flex gap-2"><button class="btn-primary">Create shipment</button><a href="{{ route('shipments.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
@endsection
