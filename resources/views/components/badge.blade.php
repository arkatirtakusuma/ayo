@props([
    'variant' => 'gray',
    'dot' => false,
])

@php
    $styles = [
        'blue' => 'bg-blue-100 text-blue-800',
        'green' => 'bg-emerald-100 text-emerald-800',
        'amber' => 'bg-amber-100 text-amber-800',
        'red' => 'bg-red-100 text-red-800',
        'gray' => 'bg-slate-100 text-slate-700',
    ];
    $dotStyles = [
        'blue' => 'bg-blue-500',
        'green' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'red' => 'bg-red-500',
        'gray' => 'bg-slate-500',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ' . ($styles[$variant] ?? $styles['gray'])]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotStyles[$variant] ?? $dotStyles['gray'] }}"></span>
    @endif
    {{ $slot }}
</span>