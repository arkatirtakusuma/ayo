<x-layouts.operator title="Pengaturan Pagu Kelurahan — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="pagu">
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Pengaturan Pagu Kelurahan</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Atur batas maksimal anggaran (pagu) untuk usulan warga pada Tahun Anggaran <strong>{{ $tahunAktif }}</strong>.
            </p>
        </div>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-6">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-6">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <form method="POST" action="{{ route('setting.pagu.simpan') }}" x-data="{ mode: '{{ old('mode', $mode) }}' }">
        @csrf
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Kolom Kiri: Pilihan Mode --}}
            <div class="lg:col-span-1 space-y-4">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Kebijakan Pagu</h3>
                    
                    <div class="space-y-3">
                        <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition"
                               :class="mode === 'sama_rata' ? 'border-primary-500 bg-primary-50 dark:bg-primary-500/10' : 'border-slate-200 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/5'">
                            <input type="radio" name="mode" value="sama_rata" x-model="mode" class="mt-1 rounded-full border-slate-300 text-primary-600 focus:ring-primary-500">
                            <div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white">Sama Rata</div>
                                <div class="text-xs text-slate-500 mt-0.5">Semua kelurahan memiliki batas pagu yang sama.</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition"
                               :class="mode === 'berbeda' ? 'border-primary-500 bg-primary-50 dark:bg-primary-500/10' : 'border-slate-200 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/5'">
                            <input type="radio" name="mode" value="berbeda" x-model="mode" class="mt-1 rounded-full border-slate-300 text-primary-600 focus:ring-primary-500">
                            <div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white">Berbeda per Kelurahan</div>
                                <div class="text-xs text-slate-500 mt-0.5">Tentukan nominal pagu secara spesifik untuk masing-masing kelurahan.</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Input Nominal --}}
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-2xl p-5 shadow-sm">
                    
                    {{-- Mode Sama Rata --}}
                    <div x-show="mode === 'sama_rata'" x-transition style="display: none;">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Nominal Pagu (Sama Rata)</h3>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Batas Maksimal Pagu (Rp) <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-slate-500 text-sm font-bold">Rp</span>
                                </div>
                                <input type="text" name="nominal_sama" value="{{ old('nominal_sama', $paguGlobal ? number_format($paguGlobal->nominal, 0, '', '') : '') }}"
                                       :disabled="mode !== 'sama_rata'" 
                                       oninput="formatRupiah(this)"
                                       class="w-full pl-10 rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-2.5 focus:bg-white dark:focus:bg-[#16171C] focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition">
                            </div>
                            <p class="text-xs text-slate-500 mt-2">Nilai ini akan otomatis diterapkan ke semua kelurahan.</p>
                        </div>
                    </div>

                    {{-- Mode Berbeda --}}
                    <div x-show="mode === 'berbeda'" x-transition style="display: none;">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Nominal Pagu (Berbeda per Kelurahan)</h3>
                        <div class="overflow-x-auto border border-slate-200 dark:border-white/10 rounded-xl">
                            <table class="w-full text-sm">
                                <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                                    <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                                        <th class="text-left px-4 py-3 font-semibold">Nama Kelurahan</th>
                                        <th class="text-left px-4 py-3 font-semibold w-1/2">Batas Pagu (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                    @foreach($kelurahans as $kel)
                                        <tr>
                                            <td class="px-4 py-2 font-medium text-slate-800 dark:text-slate-200">{{ $kel->nama }}</td>
                                            <td class="px-4 py-2">
                                                <div class="relative">
                                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                        <span class="text-slate-500 text-xs font-bold">Rp</span>
                                                    </div>
                                                    <input type="text" name="nominal_kelurahan[{{ $kel->id }}]" 
                                                           value="{{ old('nominal_kelurahan.'.$kel->id, isset($paguPerKelurahan[$kel->id]) ? number_format($paguPerKelurahan[$kel->id]->nominal, 0, '', '') : '') }}"
                                                           :disabled="mode !== 'berbeda'"
                                                           oninput="formatRupiah(this)"
                                                           class="w-full pl-9 rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-1.5 focus:bg-white dark:focus:bg-[#16171C] focus:ring-1 focus:ring-primary-500 focus:border-primary-500 transition">
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mt-6 mb-3 pt-4 border-t border-slate-100 dark:border-white/5 flex justify-end">
                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-lg shadow-primary-600/30 transition">
                            Simpan Pengaturan Pagu
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
    <script>
        // Fungsi untuk memformat input angka menjadi format ribuan saat diketik
        function formatRupiah(input) {
            // Hapus semua karakter selain angka
            let value = input.value.replace(/[^0-9]/g, '');
            
            // Format dengan titik sebagai pemisah ribuan
            if (value) {
                value = parseInt(value, 10).toLocaleString('id-ID');
            }
            
            input.value = value;
        }

        // Pastikan nilai awal terformat dengan benar saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('input[oninput="formatRupiah(this)"]').forEach(function(input) {
                if (input.value) {
                    formatRupiah(input);
                }
            });
        });
    </script>
    @endpush
</x-layouts.operator>