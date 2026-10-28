@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => '',
    'required' => false,
    'hint' => null,
    'icon' => null,
])

@php
    $hasError = $errors->has($name);
    $inputClass = 'w-full rounded-lg border px-3 py-2.5 text-sm transition focus:outline-none focus:ring-2 ' .
        ($hasError
            ? 'border-red-300 dark:border-red-500/50 focus:border-red-500 focus:ring-red-200 dark:focus:ring-red-500/20 bg-white dark:bg-white/5 text-slate-900 dark:text-white'
            : 'border-slate-300 dark:border-white/10 focus:border-primary-500 focus:ring-primary-100 dark:focus:ring-primary-500/20 bg-white dark:bg-white/5 text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-white/30');
@endphp

<div>
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
            {{ $label }}
            @if ($required)<span class="text-red-500">*</span>@endif
        </label>
    @endif

    <div class="relative">
        @if ($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4 text-slate-400 dark:text-white/40 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        @endif
        <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}"
               value="{{ old($name, $value) }}"
               @if ($required) required @endif
               {{ $attributes->merge(['class' => $inputClass . ($icon ? ' pl-10' : '')]) }}>
    </div>

    @if ($hasError)
        <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-slate-500 dark:text-white/40">{{ $hint }}</p>
    @endif
</div>