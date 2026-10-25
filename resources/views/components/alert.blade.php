@props([
    'type' => 'info',
    'title' => null,
])

@php
    $styles = [
        'info' => 'bg-blue-50 border-blue-200 text-blue-800',
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
        'error' => 'bg-red-50 border-red-200 text-red-800',
    ];
    $icons = [
        'info' => 'info',
        'success' => 'check-circle-2',
        'warning' => 'alert-triangle',
        'error' => 'alert-circle',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border p-4 text-sm ' . ($styles[$type] ?? $styles['info'])]) }}>
    <div class="flex items-start gap-3">
        <i data-lucide="{{ $icons[$type] ?? 'info' }}" class="w-5 h-5 flex-shrink-0 mt-0.5"></i>
        <div class="flex-1">
            @if ($title)<div class="font-semibold mb-1">{{ $title }}</div>@endif
            <div>{{ $slot }}</div>
        </div>
    </div>
</div>