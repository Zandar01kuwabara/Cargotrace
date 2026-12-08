@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
    <div class="mb-5 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Notifications</h1>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-secondary btn-sm">Mark all as read</button></form>
    </div>
    <div class="space-y-2">
        @forelse ($notifications as $n)
            @php $color = ['warning' => 'border-orange-300 bg-orange-50', 'danger' => 'border-red-300 bg-red-50', 'success' => 'border-emerald-300 bg-emerald-50'][$n->data['level'] ?? ''] ?? 'border-slate-200 bg-white'; @endphp
            <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
                <button class="w-full rounded-lg border p-3 text-left hover:shadow {{ $color }} {{ $n->read_at ? 'opacity-60' : '' }}">
                    <p class="text-sm font-semibold">@unless ($n->read_at)<span class="mr-1 inline-block h-2 w-2 rounded-full bg-indigo-600"></span>@endunless{{ $n->data['title'] ?? 'Notification' }}</p>
                    <p class="text-sm text-slate-600">{{ $n->data['body'] ?? '' }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $n->created_at->utc()->format('Y-m-d H:i') }} UTC</p>
                </button>
            </form>
        @empty
            <p class="card text-center text-sm text-slate-500">You have no notifications.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
@endsection
