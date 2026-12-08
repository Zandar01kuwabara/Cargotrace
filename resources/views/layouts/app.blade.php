<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CargoTrace') · CargoTrace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $link = fn ($route, $label, $pattern = null) => '<a href="'.route($route).'" class="nav-link '.(request()->routeIs($pattern ?? $route.'*') ? 'nav-link-active' : '').'">'.e($label).'</a>';
@endphp
<div class="flex min-h-screen flex-col md:flex-row">
    <header class="flex items-center justify-between bg-slate-900 px-4 py-3 text-white md:hidden">
        <span class="text-lg font-bold">CargoTrace</span>
        <button id="nav-toggle" type="button" class="rounded p-1 hover:bg-slate-800" aria-label="Toggle navigation">☰</button>
    </header>

    <aside id="sidebar" class="hidden w-full shrink-0 bg-slate-900 p-4 md:block md:w-60">
        <a href="{{ route('dashboard') }}" class="mb-6 hidden text-xl font-bold text-white md:block">CargoTrace</a>
        <nav class="space-y-1" aria-label="Main">
            {!! $link('dashboard', 'Dashboard') !!}
            {!! $link('shipments.index', 'Shipments', 'shipments.*') !!}
            {!! $link('exceptions.index', 'Exceptions') !!}
            {!! $link('notifications.index', 'Notifications'.($unread ? " ($unread)" : '')) !!}
            @if ($user->isStaff())
                <p class="px-3 pt-4 text-xs font-semibold uppercase text-slate-500">Master data</p>
                {!! $link('carriers.index', 'Carriers', 'carriers.*') !!}
                {!! $link('locations.index', 'Locations', 'locations.*') !!}
            @endif
            @if ($user->isAdmin())
                <p class="px-3 pt-4 text-xs font-semibold uppercase text-slate-500">Administration</p>
                {!! $link('admin.users.index', 'Users', 'admin.users.*') !!}
                {!! $link('admin.audit-logs.index', 'Audit log') !!}
                {!! $link('admin.settings.edit', 'Settings') !!}
            @endif
        </nav>
        <div class="mt-8 border-t border-slate-700 pt-4 text-sm text-slate-300">
            <p class="font-medium text-white">{{ $user->name }}</p>
            <p class="mb-2 text-xs">{{ $user->role->label() }}</p>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="text-xs text-indigo-300 underline hover:text-white">Sign out</button>
            </form>
        </div>
    </aside>

    <main class="min-w-0 flex-1 p-4 md:p-8">
        @if (session('success'))
            <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        <x-errors />
        @yield('content')
    </main>
</div>
</body>
</html>
