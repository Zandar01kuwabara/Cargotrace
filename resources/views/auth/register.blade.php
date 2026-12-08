@extends('layouts.guest')
@section('title', 'Register')
@section('content')
    <h2 class="mb-4 text-lg font-semibold">Create a customer account</h2>
    <x-errors />
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-field name="name" label="Full name" required />
        <x-field name="email" label="Email" type="email" required />
        <x-field name="company" label="Company" />
        <x-field name="password" label="Password" type="password" required hint="At least 8 characters." autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <button class="btn-primary w-full">Register</button>
    </form>
    <p class="mt-4 text-center text-sm text-slate-500">Already registered? <a class="text-indigo-600 underline" href="{{ route('login') }}">Sign in</a></p>
@endsection
