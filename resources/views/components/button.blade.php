@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'iconRight' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed';
    $variants = [
        'primary' => 'bg-primary-600 hover:bg-primary-700 text-white shadow-sm shadow-primary-600/20',
        'secondary' => 'bg-white hover:bg-slate-50 text-slate-900 border border-slate-300',
        'ghost' => 'hover:bg-slate-100 text-slate-700',
        'danger' => 'bg-red-600 hover:bg-red-700 text-white shadow-sm shadow-red-600/20',
        'dark' => 'bg-slate-900 hover:bg-slate-800 text-white',
    ];
    $sizes = [
        'sm' => 'px-3 py-2 text-xs',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-6 py-3.5 text-base',
    ];
    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="w-4 h-4"></i>@endif
        {{ $slot }}
        @if ($iconRight)<i data-lucide="{{ $iconRight }}" class="w-4 h-4"></i>@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="w-4 h-4"></i>@endif
        {{ $slot }}
        @if ($iconRight)<i data-lucide="{{ $iconRight }}" class="w-4 h-4"></i>@endif
    </button>
@endif