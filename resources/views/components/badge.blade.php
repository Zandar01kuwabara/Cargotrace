@props(['color' => 'slate'])
@php
    $map = [
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'sky' => 'bg-sky-100 text-sky-700 ring-sky-200',
        'indigo' => 'bg-indigo-100 text-indigo-700 ring-indigo-200',
        'blue' => 'bg-blue-100 text-blue-700 ring-blue-200',
        'emerald' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        'zinc' => 'bg-zinc-200 text-zinc-700 ring-zinc-300',
        'yellow' => 'bg-yellow-100 text-yellow-800 ring-yellow-200',
        'orange' => 'bg-orange-100 text-orange-800 ring-orange-200',
        'red' => 'bg-red-100 text-red-700 ring-red-200',
        'green' => 'bg-green-100 text-green-700 ring-green-200',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset', $map[$color] ?? $map['slate']]) }}>{{ $slot }}</span>
