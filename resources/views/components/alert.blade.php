@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => true,
    'autoDismiss' => null,
])

@php
    $styles = [
        'info' => 'bg-blue-50 border-blue-200 text-blue-800 dark:bg-blue-500/10 dark:border-blue-500/30 dark:text-blue-300',
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-800 dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-300',
        'error' => 'bg-red-50 border-red-200 text-red-800 dark:bg-red-500/10 dark:border-red-500/30 dark:text-red-300',
    ];
    $icons = [
        'info' => 'info',
        'success' => 'check-circle-2',
        'warning' => 'alert-triangle',
        'error' => 'alert-circle',
    ];
    // Default auto-dismiss: success/info = 6 detik, warning/error = tidak
    $autoDismiss = $autoDismiss ?? (in_array($type, ['success', 'info']) ? 6 : 0);
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border p-4 text-sm ' . ($styles[$type] ?? $styles['info'])]) }}
     x-data="{ show: true }"
     x-show="show"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 -translate-y-1"
     @if ($autoDismiss > 0)
         x-init="setTimeout(() => show = false, {{ $autoDismiss * 1000 }})"
     @endif>
    <div class="flex items-start gap-3">
        <i data-lucide="{{ $icons[$type] ?? 'info' }}" class="w-5 h-5 flex-shrink-0 mt-0.5"></i>
        <div class="flex-1 min-w-0">
            @if ($title)
                <div class="font-semibold mb-1">{{ $title }}</div>
            @endif
            <div>{{ $slot }}</div>
        </div>
        @if ($dismissible)
            <button type="button"
                    x-on:click="show = false"
                    aria-label="Tutup notifikasi"
                    class="flex-shrink-0 -m-1 p-1 rounded hover:bg-black/5 dark:hover:bg-white/5 transition opacity-70 hover:opacity-100">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        @endif
    </div>
</div>