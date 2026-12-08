<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') · CargoTrace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 to-indigo-900 font-sans antialiased">
<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
    <div class="mb-6 text-center text-white">
        <h1 class="text-3xl font-bold tracking-tight">CargoTrace</h1>
        <p class="text-sm text-slate-300">Global shipment visibility &amp; tracking platform</p>
    </div>
    <div class="rounded-2xl bg-white p-6 shadow-xl">@yield('content')</div>
</main>
</body>
</html>
