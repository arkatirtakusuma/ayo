<x-layouts.app title="Lacak Usulan — AYO">
    <div class="max-w-2xl mx-auto py-12 px-4 sm:px-6">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-primary-100 text-primary-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="search" class="w-8 h-8"></i>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Lacak Status Usulan</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">Masukkan Kode Usulan (Kode AYO) yang Anda terima.</p>
        </div>

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-6 sm:p-8 shadow-sm">
            @if ($errors->any())
                <div class="mb-4 p-3 bg-red-50 text-red-700 rounded-lg text-sm border border-red-200">
                    @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('cek-status.cari') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Kode Usulan</label>
                    <input type="text" name="kode" value="{{ old('kode', $kode) }}" required placeholder="Contoh: AYO-YOG-2027-A04EA"
                           class="w-full text-center font-mono text-lg tracking-widest rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-white/5 px-4 py-3 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 transition uppercase">
                </div>
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl px-4 py-3 transition shadow-sm">
                    Cari Usulan
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>