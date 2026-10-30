<x-layouts.app title="Usulan Terkirim — AYO">
    <div class="max-w-md mx-auto px-4 py-16 text-center">
        <div class="w-20 h-20 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-6">
            <i data-lucide="check-circle-2" class="w-10 h-10 text-emerald-600"></i>
        </div>
        
        <h1 class="text-2xl font-bold text-slate-900 mb-2">Usulan Berhasil Dikirim!</h1>
        <p class="text-sm text-slate-500 mb-8">Terima kasih telah berkontribusi untuk pembangunan lingkungan Anda. Usulan Anda akan segera diverifikasi oleh pihak Kelurahan.</p>

        <div class="bg-slate-50 border border-slate-200 rounded-xl p-6 mb-8">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest mb-2">Kode Usulan Anda</p>
            <div class="font-mono text-xl font-bold text-primary-600">{{ $kode }}</div>
            <p class="text-[10px] text-slate-400 mt-2">*Simpan kode ini untuk melacak status usulan Anda.</p>
        </div>

        <div class="space-y-3">
            <a href="{{ route('cek-status.detail', $kode) }}" class="block w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl px-4 py-3 transition">
                Lacak Status Usulan
            </a>
            <a href="{{ route('warga.beranda') }}" class="block w-full bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold rounded-xl px-4 py-3 transition">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</x-layouts.app>