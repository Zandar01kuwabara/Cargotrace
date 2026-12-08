@extends('layouts.guest')
@section('title', 'Sign in')
@section('content')
    <h2 class="mb-4 text-lg font-semibold">Sign in</h2>
    <x-errors />
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded"> Remember me</label>
        <button class="btn-primary w-full">Sign in</button>
    </form>
    <p class="mt-4 text-center text-sm text-slate-500">New customer? <a class="text-indigo-600 underline" href="{{ route('register') }}">Create an account</a></p>

    @if ($demoAccounts)
        <div class="mt-5 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
            <p class="mb-1 font-semibold">Demo accounts (password: <code>{{ env('DEMO_PASSWORD', 'Password123!') }}</code>)</p>
            <ul class="space-y-0.5">
                <li>Admin: admin@cargotrace.test</li>
                <li>Operator: operator1@cargotrace.test</li>
                <li>Customer: customer1@cargotrace.test</li>
            </ul>
        </div>
    @endif
@endsection
