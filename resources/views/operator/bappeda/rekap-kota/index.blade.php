<x-layouts.operator title="Rekap {{ label_wilayah_induk() }} — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="rekap-kota">

    @push('styles')
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <style>
        /* --- STYLING QUILL KUSTOM (PAKSA BORDER) --- */
        .ql-toolbar.ql-snow {
            border: 1px solid #cbd5e1 !important;
            border-bottom: none !important;
            border-top-left-radius: 0.5rem;
            border-top-right-radius: 0.5rem;
            background-color: #f8fafc !important;
            padding: 8px !important;
        }
        .ql-container.ql-snow {
            border: 1px solid #cbd5e1 !important;
            border-top: none !important;
            border-bottom-left-radius: 0.5rem;
            border-bottom-right-radius: 0.5rem;
            font-family: inherit !important;
            font-size: 14px !important;
            background-color: #ffffff !important;
        }

        /* Dark Mode Quill */
        .dark .ql-toolbar.ql-snow {
            border-color: rgba(255,255,255,0.1) !important;
            background-color: rgba(255,255,255,0.05) !important;
        }
        .dark .ql-container.ql-snow {
            border-color: rgba(255,255,255,0.1) !important;
            background-color: #0F1014 !important;
            color: white !important;
        }
        .dark .ql-snow .ql-stroke { stroke: #cbd5e1 !important; }
        .dark .ql-snow .ql-picker { color: #cbd5e1 !important; }
        .dark .ql-snow .ql-picker-options { background-color: #16171C !important; border-color: rgba(255,255,255,0.1) !important; }
    </style>
    @endpush

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4" title="Validasi Gagal">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Rekap {{ label_wilayah_induk() }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Daftar usulan yang masuk ke Rekap {{ label_wilayah_induk() }}. Kelola status pembahasan TAPD, kelayakan, dan hasil Forum Musrenbang.
        </p>
    </div>

    {{-- Statistik Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Total Rekap', 'value' => $stats['total_masuk_rekap'] ?? 0, 'icon' => 'inbox', 'color' => 'slate'],
                ['label' => 'Baru', 'value' => $stats['belum_diputuskan'] ?? 0, 'icon' => 'clock', 'color' => 'amber'],
                ['label' => 'Dibahas TAPD', 'value' => $stats['dibahas'] ?? 0, 'icon' => 'message-square', 'color' => 'blue'],
                ['label' => 'Layak Musrenbang', 'value' => $stats['layak_musrenbang'] ?? 0, 'icon' => 'check-circle-2', 'color' => 'emerald'],
                ['label' => 'Ditolak', 'value' => $stats['ditolak'] ?? 0, 'icon' => 'x-circle', 'color' => 'rose'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <i data-lucide="{{ $card['icon'] }}" class="w-4 h-4 text-{{ $card['color'] }}-500"></i>
                    <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">{{ $card['label'] }}</div>
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $card['value'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Tab Filter (5 Tab) --}}
    @php
        $tabs = [
            'semua' => ['label' => 'Semua Rekap', 'count' => $stats['total_masuk_rekap'] ?? 0],
            'belum' => ['label' => 'Baru', 'count' => $stats['belum_diputuskan'] ?? 0],
            'dibahas' => ['label' => 'Dibahas TAPD', 'count' => $stats['dibahas'] ?? 0],
            'layak' => ['label' => 'Layak Musrenbang', 'count' => $stats['layak_musrenbang'] ?? 0],
            'ditolak' => ['label' => 'Ditolak', 'count' => $stats['ditolak'] ?? 0],
        ];
    @endphp
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex flex-wrap gap-2 shadow-sm">
        @foreach ($tabs as $key => $tab)
            <a href="{{ route('operator.bappeda.rekap-kota', ['status' => $key]) }}"
               class="text-xs font-medium px-4 py-2 rounded-lg transition {{ $status === $key ? 'bg-primary-600 text-white shadow-md' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
                {{ $tab['label'] }} ({{ $tab['count'] }})
            </a>
        @endforeach
    </div>

    {{-- List Data --}}
    @if ($rekap->isEmpty())
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-12 text-center shadow-sm">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-4">
                <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
            </div>
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Belum ada data rekap</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada usulan pada kategori ini.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($rekap as $item)
                @php
                    // Menentukan Warna dan Label Badge Status
                    $statusVal = $item->status->value;
                    if ($statusVal === 'DIPUTUSKAN') {
                        $color = 'emerald'; $label = 'LAYAK MUSRENBANG';
                    } elseif ($statusVal === 'DITOLAK') {
                        $color = 'rose'; $label = 'DITOLAK BAPPEDA';
                    } elseif ($statusVal === 'DIBAHAS') {
                        $color = 'blue'; $label = 'SEDANG DIBAHAS';
                    } else {
                        $color = 'amber'; $label = 'BARU (BELUM LAYAK)';
                    }
                @endphp
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden border-l-4 border-l-{{ $color }}-500 shadow-sm">
                    
                    {{-- Header Card --}}
                    <div class="p-4 border-b border-slate-100 dark:border-white/5 flex items-start justify-between gap-3 flex-wrap">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                <span class="font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $item->kode_ayo_snapshot }}</span>
                                <span class="text-[10px] font-bold bg-{{ $color }}-100 text-{{ $color }}-800 dark:bg-{{ $color }}-500/20 dark:text-{{ $color }}-300 px-2 py-0.5 rounded uppercase">
                                    {{ $label }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">"{{ $item->teks_usulan_snapshot }}"</p>
                        </div>
                        
                        {{-- ✅ TAMBAHKAN TOMBOL DETAIL DI SINI --}}
                        <a href="{{ route('rekap-kota.detail', $item->id) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20 px-3 py-1.5 text-xs font-bold transition flex-shrink-0">
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i> Lihat Detail
                        </a>
                    </div>

                    {{-- Tampilan Catatan TAPD Tersimpan (Jika ada) --}}
                    @if($item->alasan_kelayakan)
                        <div class="p-4 bg-slate-50 dark:bg-white/[0.02] border-b border-slate-100 dark:border-white/5">
                            <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1 block">Catatan TAPD / Alasan Kelayakan</span>
                            <div class="text-sm text-slate-700 dark:text-slate-300 prose prose-sm dark:prose-invert max-w-none">
                                {!! $item->alasan_kelayakan !!}
                            </div>
                        </div>
                    @endif

                    {{-- Tampilan Catatan Penolakan Tersimpan (Jika ditolak) --}}
                    @if($statusVal === 'DITOLAK' && $item->catatan_musrenbang_kota)
                        <div class="p-4 bg-rose-50 dark:bg-rose-500/5 border-b border-rose-100 dark:border-rose-500/10">
                            <span class="text-[10px] font-semibold text-rose-600 uppercase tracking-wider mb-1 block">Alasan Penolakan Bappeda</span>
                            <div class="text-sm text-rose-800 dark:text-rose-300 prose prose-sm dark:prose-invert max-w-none">
                                {!! $item->catatan_musrenbang_kota !!}
                            </div>
                        </div>
                    @endif

                    {{-- Tampilan Catatan Hasil Forum Tersimpan (Jika ada) --}}
                    @if($item->status === \App\Enums\StatusRekapKota::SELESAI && $item->catatan_musrenbang_kota)
                        <div class="p-4 bg-indigo-50 dark:bg-indigo-500/5 border-b border-indigo-100 dark:border-indigo-500/10">
                            <span class="text-[10px] font-semibold text-indigo-600 uppercase tracking-wider mb-1 block">Catatan Hasil Forum Musrenbang</span>
                            <div class="text-sm text-indigo-800 dark:text-indigo-300 prose prose-sm dark:prose-invert max-w-none">
                                {!! $item->catatan_musrenbang_kota !!}
                            </div>
                        </div>
                    @endif

                    {{-- Bagian Aksi (Berdasarkan Status) --}}
                    <div class="p-4 bg-slate-50/50 dark:bg-white/[0.01] space-y-3">
                        
                        {{-- Aksi Jika BARU atau DIBAHAS --}}
                        @if(in_array($statusVal, ['BARU', 'DIBAHAS']))
                            
                            {{-- 1. Akordion Edit TAPD --}}
                            <details class="border border-slate-200 dark:border-white/10 rounded-xl bg-white dark:bg-[#16171C] overflow-hidden group">
                                <summary class="cursor-pointer text-sm font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 px-4 py-3 flex items-center justify-between">
                                    <div class="flex items-center gap-2"><i data-lucide="clipboard-list" class="w-4 h-4 text-slate-500"></i> Edit Catatan Pembahasan TAPD</div>
                                    <i data-lucide="chevron-down" class="w-4 h-4 group-open:rotate-180 transition-transform"></i>
                                </summary>
                                <div class="p-4 border-t border-slate-200 dark:border-white/10">
                                    <form method="POST" action="{{ route('rekap-kota.catatan-tapd', $item->id) }}" class="space-y-3">
                                        @csrf
                                        <div class="quill-editor-wrapper rounded-lg border border-slate-300 dark:border-white/10 overflow-hidden bg-white dark:bg-[#0F1014] focus-within:ring-2 focus-within:ring-primary-500 transition-all">
                                            <input type="hidden" name="catatan_tapd" class="quill-hidden-input" value="{{ $item->alasan_kelayakan }}">
                                            <div class="quill-editor" style="height: 100px;"></div>
                                        </div>
                                        <div class="flex justify-end">
                                            <button type="submit" class="rounded-lg bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold px-6 py-2 transition">Simpan Catatan TAPD</button>
                                        </div>
                                    </form>
                                </div>
                            </details>

                            {{-- 2. Akordion Putusan Kelayakan --}}
                            <details class="border border-slate-200 dark:border-white/10 rounded-xl bg-white dark:bg-[#16171C] overflow-hidden group">
                                <summary class="cursor-pointer text-sm font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 px-4 py-3 flex items-center justify-between">
                                    <div class="flex items-center gap-2"><i data-lucide="gavel" class="w-4 h-4 text-primary-500"></i> Putusan Kelayakan Bappeda</div>
                                    <i data-lucide="chevron-down" class="w-4 h-4 group-open:rotate-180 transition-transform"></i>
                                </summary>
                                <div class="p-4 border-t border-slate-200 dark:border-white/10">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        {{-- Form Layak (Hijau) --}}
                                        <div class="border border-emerald-200 dark:border-emerald-500/30 rounded-xl bg-emerald-50/50 dark:bg-emerald-500/5 p-4 flex flex-col justify-between">
                                            <form method="POST" action="{{ route('operator.bappeda.rekap-kota.layak', $item->id) }}" class="space-y-3">
                                                @csrf
                                                <h4 class="text-sm font-bold text-emerald-700 dark:text-emerald-400 mb-2 flex items-center gap-1.5">
                                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i> Tandai Layak Musrenbang
                                                </h4>
                                                <div class="quill-editor-wrapper rounded-lg border border-slate-300 dark:border-white/10 overflow-hidden bg-white dark:bg-[#0F1014] focus-within:ring-2 focus-within:ring-emerald-500/20 focus-within:border-emerald-500 transition-all">
                                                    <input type="hidden" name="alasan_kelayakan" class="quill-hidden-input" required>
                                                    <div class="quill-editor" style="height: 80px;"></div>
                                                </div>
                                                <button type="submit" class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2.5 transition mt-2">
                                                    Simpan & Tandai Layak
                                                </button>
                                            </form>
                                        </div>

                                        {{-- Form Tolak (Merah) --}}
                                        <div class="border border-rose-200 dark:border-rose-500/30 rounded-xl bg-rose-50/50 dark:bg-rose-500/5 p-4 flex flex-col justify-between">
                                            <form method="POST" action="{{ route('rekap-kota.tidak-layak', $item->id) }}" class="space-y-3">
                                                @csrf
                                                <h4 class="text-sm font-bold text-rose-700 dark:text-rose-400 mb-2 flex items-center gap-1.5">
                                                    <i data-lucide="x-circle" class="w-4 h-4"></i> Tandai Tidak Layak / Tolak
                                                </h4>
                                                <div class="quill-editor-wrapper rounded-lg border border-slate-300 dark:border-white/10 overflow-hidden bg-white dark:bg-[#0F1014] focus-within:ring-2 focus-within:ring-rose-500/20 focus-within:border-rose-500 transition-all">
                                                    <input type="hidden" name="alasan_tidak_layak" class="quill-hidden-input" required>
                                                    <div class="quill-editor" style="height: 80px;"></div>
                                                </div>
                                                <button type="submit" class="w-full rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold py-2.5 transition mt-2" onclick="return confirm('Yakin ingin menolak usulan ini?');">
                                                    Simpan & Tolak Usulan
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </details>

                        {{-- Aksi Jika LAYAK (DIPUTUSKAN) --}}
                        @elseif($statusVal === 'DIPUTUSKAN')
                            <details class="border border-indigo-200 dark:border-indigo-500/30 rounded-xl bg-indigo-50/50 dark:bg-indigo-500/5 overflow-hidden group">
                                <summary class="cursor-pointer text-sm font-bold text-indigo-700 dark:text-indigo-400 px-4 py-3 flex items-center justify-between">
                                    <div class="flex items-center gap-2"><i data-lucide="gavel" class="w-4 h-4"></i> Input Hasil Forum Musrenbang {{ label_wilayah_induk() }}</div>
                                    <i data-lucide="chevron-down" class="w-4 h-4 group-open:rotate-180 transition-transform"></i>
                                </summary>
                                <div class="p-4 border-t border-indigo-200 dark:border-indigo-500/20">
                                    <form method="POST" action="{{ route('rekap-kota.hasil-musrenbang', $item->id) }}" class="space-y-4">
                                        @csrf
                                        {{-- Dibuat Atas Bawah (Stacked) --}}
                                        <div class="flex flex-col space-y-3">
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Hasil Keputusan</label>
                                                <select name="hasil_musrenbang" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#0F1014] text-sm px-3 py-2">
                                                    <option value="">— Pilih Hasil —</option>
                                                    @foreach(\App\Enums\HasilMusrenbangKota::cases() as $h)
                                                        <option value="{{ $h->value }}">{{ $h->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan Forum</label>
                                                
                                                {{-- ✅ GANTI TEXTAREA DENGAN QUILL --}}
                                                <div class="quill-editor-wrapper rounded-lg border border-slate-300 dark:border-white/10 overflow-hidden bg-white dark:bg-[#0F1014] focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-500 transition-all">
                                                    <input type="hidden" name="catatan_musrenbang" class="quill-hidden-input" required>
                                                    <div class="quill-editor" style="height: 100px;"></div>
                                                </div>
                                                
                                            </div>
                                        </div>
                                        <div class="flex justify-end mt-2">
                                            <button type="submit" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold px-6 py-2 transition">
                                                Simpan Hasil & Pindahkan ke Arsip
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </details>

                        {{-- Aksi Jika DITOLAK --}}
                        @elseif($statusVal === 'DITOLAK')
                            <div class="p-4 border border-rose-200 dark:border-rose-500/30 rounded-xl bg-rose-50/50 dark:bg-rose-500/5">
                                <div class="flex items-center gap-2 mb-2 text-rose-700 dark:text-rose-400 font-bold">
                                    <i data-lucide="alert-circle" class="w-4 h-4"></i> Usulan Telah Ditolak Bappeda
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-400 mb-4">Anda dapat mengarsipkan usulan ini secara permanen atau membatalkan penolakan untuk membahasnya kembali.</p>
                                <div class="flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('rekap-kota.arsipkan-ditolak', $item->id) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold px-4 py-2 transition" onclick="return confirm('Pindahkan ke Arsip permanen?');">
                                            Arsipkan Usulan
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('rekap-kota.batalkan-penolakan', $item->id) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold px-4 py-2 transition" onclick="return confirm('Batalkan penolakan dan kembalikan ke antrean Belum Layak?');">
                                            Batalkan Penolakan
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        @if ($rekap->hasPages())
            <div class="mt-4">{{ $rekap->appends(request()->query())->links() }}</div>
        @endif
    @endif

    @push('scripts')
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.quill-editor-wrapper').forEach(wrapper => {
                let editorDiv = wrapper.querySelector('.quill-editor');
                let hiddenInput = wrapper.querySelector('.quill-hidden-input');
                let existingContent = hiddenInput.value;

                let quill = new Quill(editorDiv, {
                    theme: 'snow',
                    modules: { 
                        toolbar: [
                            ['bold', 'italic', 'underline'], 
                            [{ 'list': 'ordered'}, { 'list': 'bullet' }], 
                            ['clean']
                        ] 
                    },
                    placeholder: 'Ketik catatan atau alasan di sini...'
                });

                if (existingContent) {
                    quill.clipboard.dangerouslyPasteHTML(existingContent);
                }

                quill.on('text-change', function() {
                    let html = quill.root.innerHTML;
                    if (html === '<p><br></p>') html = '';
                    hiddenInput.value = html;
                });
            });
        });
    </script>
    @endpush
</x-layouts.operator>