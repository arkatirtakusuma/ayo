<x-layouts.app title="Detail Usulan — AYO">
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Lengkapi Detail Usulan</h1>
            <p class="text-sm text-slate-500 mt-1">Data ini diperlukan untuk memvalidasi usulan Anda.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-800">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 mb-6">
            <h3 class="text-xs font-bold uppercase text-slate-500 mb-1">Usulan Anda:</h3>
            <p class="text-sm text-slate-900">"{{ $data['permasalahan'] }}"</p>
            @if($kamus)
                <div class="mt-2 inline-flex items-center gap-1.5 px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-semibold">
                    <i data-lucide="sparkles" class="w-3 h-3"></i>
                    Menggunakan Kamus: {{ $kamus->nama_item }}
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('warga.usulan.simpan') }}" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
            @csrf
            
            <div>
                <label class="block text-sm font-semibold text-slate-900 mb-1">Lokasi Pekerjaan / Detail Lokasi <span class="text-red-500">*</span></label>
                <input type="text" name="lokasi_pekerjaan_teks" required value="{{ old('lokasi_pekerjaan_teks') }}" placeholder="Contoh: RT 05 RW 02, Depan Pasar" class="w-full rounded-xl border border-slate-300 bg-white text-sm px-4 py-2 focus:border-primary-500">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-1">Volume (Opsional)</label>
                    <input type="number" name="volume" value="{{ old('volume') }}" placeholder="Misal: 100" class="w-full rounded-xl border border-slate-300 bg-white text-sm px-4 py-2 focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-1">Satuan</label>
                    <input type="text" name="satuan" value="{{ old('satuan', $kamus->satuan ?? '') }}" placeholder="Misal: Meter, Unit" class="w-full rounded-xl border border-slate-300 bg-white text-sm px-4 py-2 focus:border-primary-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-1">Nama Kontak (Opsional)</label>
                    <input type="text" name="contact_person" value="{{ old('contact_person', auth()->user()->name) }}" class="w-full rounded-xl border border-slate-300 bg-white text-sm px-4 py-2 focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-1">No HP Kontak (Opsional)</label>
                    <input type="text" name="contact_hp" value="{{ old('contact_hp', auth()->user()->no_hp) }}" class="w-full rounded-xl border border-slate-300 bg-white text-sm px-4 py-2 focus:border-primary-500">
                </div>
            </div>

            <div class="pt-4 flex justify-between items-center">
                <a href="{{ route('warga.usulan.input') }}" class="text-sm text-slate-500 hover:text-slate-800">Batal</a>
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl px-8 py-3 transition shadow-sm">
                    Kirim Usulan
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>