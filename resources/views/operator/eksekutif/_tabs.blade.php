<div class="flex flex-wrap gap-2 border-b border-slate-200 dark:border-white/10 mb-6">
    <a href="{{ route('eksekutif.analisis') }}" 
       class="px-5 py-3 text-sm font-bold border-b-2 transition-colors flex items-center gap-2
       {{ request()->routeIs('eksekutif.analisis') ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
        <i data-lucide="bar-chart-2" class="w-4 h-4"></i> Penerjemahan Aspirasi
    </a>
    <a href="{{ route('eksekutif.analisis.perencanaan') }}" 
       class="px-5 py-3 text-sm font-bold border-b-2 transition-colors flex items-center gap-2
       {{ request()->routeIs('eksekutif.analisis.perencanaan') ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
        <i data-lucide="trophy" class="w-4 h-4"></i> Peringkat Kualitas Perencanaan
    </a>
    <a href="{{ route('eksekutif.analisis.kampung') }}" 
       class="px-5 py-3 text-sm font-bold border-b-2 transition-colors flex items-center gap-2
       {{ request()->routeIs('eksekutif.analisis.kampung') ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
        <i data-lucide="home" class="w-4 h-4"></i> Kualitas Konsep Kampung
    </a>
</div>