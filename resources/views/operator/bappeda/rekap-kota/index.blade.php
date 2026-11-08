<x-layouts.operator title="Rekap {{ label_wilayah_induk() }} — AYO" activeMenu="rekap-kota">

    @push('styles')
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <style>
        /* ✅ HAPUS SEMUA BORDER INTERNAL QUILL */
        .ql-toolbar.ql-snow {
            border: none !important; /* Hilangkan border luar */
            border-bottom: 1px solid #e2e8f0 !important; /* Hanya beri garis pemisah bawah */
            background-color: #f8fafc !important;
            padding: 8px !important;
        }
        .ql-container.ql-snow {
            border: none !important; /* Hilangkan border luar */
            background-color: transparent !important;
            font-family: inherit !important;
            font-size: 14px !important;
        }

        /* Dark Mode Quill */
        .dark .ql-toolbar.ql-snow {
            border-bottom: 1px solid rgba(255,255,255,0.1) !important;
            background-color: rgba(255,255,255,0.02) !important;
        }
        .dark .ql-container.ql-snow {
            color: white !important;
        }
        .dark .ql-snow .ql-stroke { stroke: #cbd5e1 !important; }
        .dark .ql-snow .ql-picker { color: #cbd5e1 !important; }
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
            Daftar usulan yang masuk ke Rekap {{ label_wilayah_induk() }} (Diteruskan Kecamatan, Ditolak SKPD, atau Lewat SLA) dan penentuan kelayakan Musrenbang.
        </p>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
        @php
            $cards = [
                ['label' => 'Total Rekap', 'value' => $stats['total_masuk_rekap'] ?? 0, 'icon' => 'inbox', 'color' => 'blue'],
                ['label' => 'Layak Musrenbang', 'value' => $stats['layak_musrenbang'] ?? 0, 'icon' => 'check-circle-2', 'color' => 'emerald'],
                ['label' => 'Belum Diputuskan', 'value' => $stats['belum_diputuskan'] ?? 0, 'icon' => 'clock', 'color' => 'amber'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-8 h-8 rounded-lg bg-{{ $card['color'] }}-500/10 flex items-center justify-center">
                        <i data-lucide="{{ $card['icon'] }}" class="w-4 h-4 text-{{ $card['color'] }}-600 dark:text-{{ $card['color'] }}-400"></i>
                    </div>
                </div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $card['value'] }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-500 mt-0.5">{{ $card['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Tab Filter --}}
    @php
        $tabs = [
            'semua' => ['label' => 'Semua Rekap', 'count' => $stats['total_masuk_rekap'] ?? 0],
            'layak' => ['label' => 'Layak Musrenbang', 'count' => $stats['layak_musrenbang'] ?? 0],
            'belum' => ['label' => 'Belum Diputuskan', 'count' => $stats['belum_diputuskan'] ?? 0],
        ];
    @endphp
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-3 mb-4 flex flex-wrap gap-2 shadow-sm">
        @foreach ($tabs as $key => $tab)
            {{-- ✅ PERBAIKAN ROUTE INDEX --}}
            <a href="{{ route('operator.bappeda.rekap-kota', ['status' => $key]) }}"
               class="text-xs font-medium px-3 py-1.5 rounded-lg transition {{ $status === $key ? 'bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/30 text-primary-700 dark:text-primary-400' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5' }}">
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
        <div class="space-y-3">
            @foreach ($rekap as $item)
                @php
                    $isLayak = $item->layak_musrenbang_kota;
                    $color = $isLayak ? 'emerald' : 'amber';
                @endphp
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden border-l-4 border-l-{{ $color }}-500 shadow-sm transition hover:shadow-md">
                    
                    {{-- Header Card --}}
                    <div class="p-4 border-b border-slate-100 dark:border-white/5 flex items-start justify-between gap-3 flex-wrap">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                <span class="font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $item->kode_ayo_snapshot }}</span>
                                <span class="text-[10px] font-bold bg-{{ $color }}-100 dark:bg-{{ $color }}-500/15 text-{{ $color }}-800 dark:text-{{ $color }}-300 px-2 py-0.5 rounded uppercase">
                                    {{ $isLayak ? 'LAYAK MUSRENBANG' : 'BELUM LAYAK' }}
                                </span>
                                <span class="text-[10px] font-bold bg-blue-100 dark:bg-blue-500/15 text-blue-800 dark:text-blue-300 px-2 py-0.5 rounded uppercase">
                                    {{ str_replace('_', ' ', $item->alasan_masuk->value) }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-700 dark:text-slate-300 line-clamp-2">"{{ $item->teks_usulan_snapshot }}"</p>
                        </div>
                    </div>

                    {{-- Info Tambahan --}}
                    <div class="p-4 bg-slate-50 dark:bg-white/[0.02] grid md:grid-cols-2 gap-3 text-xs border-b border-slate-100 dark:border-white/5">
                        <div>
                            <div class="text-slate-500 mb-0.5">SKPD Asal</div>
                            <div class="text-slate-900 dark:text-white font-medium">{{ $item->skpdAsal?->nama ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500 mb-0.5">Ditandai Pada</div>
                            <div class="text-slate-900 dark:text-white">{{ $item->ditandai_pada ? $item->ditandai_pada->format('d M Y, H:i') : '-' }}</div>
                        </div>
                    </div>

                    {{-- Form Kelayakan & TAPD --}}
                    <div class="p-4 border-t border-slate-200 dark:border-white/5">
                        
                        {{-- Tampilan Catatan Tersimpan --}}
                        @if($item->alasan_kelayakan)
                            <div class="mb-4 p-3 bg-slate-50 dark:bg-white/5 rounded-lg border border-slate-200 dark:border-white/10">
                                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1 block">Catatan TAPD / Alasan Kelayakan</span>
                                {{-- ✅ Gunakan {!! !!} agar format HTML Quill terbaca --}}
                                <div class="text-sm text-slate-700 dark:text-slate-300 prose prose-sm dark:prose-invert max-w-none">
                                    {!! $item->alasan_kelayakan !!}
                                </div>
                            </div>
                        @endif

                        {{-- Form Catatan TAPD --}}
                        <details class="mb-3">
                            <summary class="cursor-pointer text-sm font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white inline-flex items-center gap-1.5">
                                <i data-lucide="clipboard-list" class="w-4 h-4"></i> Edit Catatan Pembahasan TAPD
                            </summary>
                            {{-- ✅ ROUTE CATATAN TAPD TANPA PREFIX (Sesuai yang Anda buat) --}}
                            <form method="POST" action="{{ route('rekap-kota.catatan-tapd', $item->id) }}" class="mt-3 space-y-3">
                                @csrf
                                <div>
                                    {{-- ✅ PERHATIKAN CLASS PADA DIV INI --}}
                                    <div class="quill-editor-wrapper rounded-lg border border-slate-300 dark:border-white/10 overflow-hidden bg-white dark:bg-[#0F1014] focus-within:ring-2 focus-within:ring-primary-500/20 focus-within:border-primary-500 transition-all">
                                        <input type="hidden" name="catatan_tapd" class="quill-hidden-input" value="{{ $item->alasan_kelayakan }}">
                                        <div class="quill-editor" style="height: 120px;"></div>
                                    </div>
                                </div>
                                <button type="submit" class="w-full sm:w-auto rounded-lg bg-slate-700 hover:bg-slate-800 text-white text-sm font-semibold px-6 py-2 transition">
                                    Simpan Catatan TAPD
                                </button>
                            </form>
                        </details>

                        {{-- Form Kelayakan Final (Jika Belum Layak) --}}
                        @if (!$isLayak)
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                {{-- Opsi 1: Tandai Layak (Hijau) --}}
                                <details class="border border-emerald-200 dark:border-emerald-500/30 rounded-lg bg-emerald-50/30 dark:bg-emerald-500/5">
                                    <summary class="cursor-pointer text-sm font-semibold text-emerald-700 dark:text-emerald-400 hover:text-emerald-800 p-3 inline-flex items-center gap-1.5 w-full">
                                        <i data-lucide="check-circle-2" class="w-4 h-4"></i> Tandai Layak Musrenbang
                                    </summary>
                                    <form method="POST" action="{{ route('operator.bappeda.rekap-kota.layak', $item->id) }}" class="p-3 pt-0 space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                                Alasan Kelayakan (Final) <span class="text-red-500">*</span>
                                            </label>
                                            <div class="quill-editor-wrapper rounded-lg border border-slate-300 dark:border-white/10 overflow-hidden bg-white dark:bg-[#0F1014] focus-within:ring-2 focus-within:ring-emerald-500/20 focus-within:border-emerald-500 transition-all">
                                                <input type="hidden" name="alasan_kelayakan" class="quill-hidden-input" required>
                                                <div class="quill-editor" style="height: 100px;"></div>
                                            </div>
                                        </div>
                                        <button type="submit" class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2 transition">
                                            Simpan & Tandai Layak
                                        </button>
                                    </form>
                                </details>

                                {{-- Opsi 2: Tandai Tidak Layak (Merah) --}}
                                <details class="border border-rose-200 dark:border-rose-500/30 rounded-lg bg-rose-50/30 dark:bg-rose-500/5">
                                    <summary class="cursor-pointer text-sm font-semibold text-rose-700 dark:text-rose-400 hover:text-rose-800 p-3 inline-flex items-center gap-1.5 w-full">
                                        <i data-lucide="x-circle" class="w-4 h-4"></i> Tandai Tidak Layak / Tolak
                                    </summary>
                                    <form method="POST" action="{{ route('rekap-kota.tidak-layak', $item->id) }}" class="p-3 pt-0 space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                                Alasan Penolakan <span class="text-red-500">*</span>
                                            </label>
                                            <textarea name="alasan_tidak_layak" rows="2" required minlength="5"
                                                      class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-rose-500"
                                                      placeholder="Contoh: Bukan kewenangan kota, atau tidak ada alokasi anggaran..."></textarea>
                                        </div>
                                        <button type="submit" class="w-full rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold py-2 transition" onclick="return confirm('Yakin ingin menolak usulan ini? Usulan akan dipindah ke Arsip.');">
                                            Simpan & Tolak Usulan
                                        </button>
                                    </form>
                                </details>
                            </div>

                        {{-- Form Setelah Layak (Input Hasil Forum & Batalkan) --}}
                        @else
                            @if ($isLayak && $item->status !== \App\Enums\StatusRekapKota::SELESAI)
                                {{-- Form Input Hasil Forum Musrenbang Kota --}}
                                <details class="mt-3 mb-2">
                                    <summary class="cursor-pointer text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 inline-flex items-center gap-1.5">
                                        <i data-lucide="gavel" class="w-4 h-4"></i> Input Hasil Forum Musrenbang Kota
                                    </summary>
                                    <form method="POST" action="{{ route('rekap-kota.hasil-musrenbang', $item->id) }}" class="mt-3 space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                                Hasil Keputusan <span class="text-red-500">*</span>
                                            </label>
                                            <select name="hasil_musrenbang" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                                                <option value="">— Pilih Hasil —</option>
                                                @foreach(\App\Enums\HasilMusrenbangKota::cases() as $h)
                                                    <option value="{{ $h->value }}">{{ $h->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                                Catatan Forum <span class="text-red-500">*</span>
                                            </label>
                                            <textarea name="catatan_musrenbang" rows="2" required minlength="5"
                                                    class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-indigo-500"
                                                    placeholder="Catatan dari forum (misal: disetujui untuk APBD 2029...)"></textarea>
                                        </div>
                                        <button type="submit" class="w-full sm:w-auto rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-6 py-2 transition shadow-sm">
                                            Simpan Hasil & Pindahkan ke Arsip
                                        </button>
                                    </form>
                                </details>
                            @endif
                            
                            {{-- Form Batalkan Kelayakan --}}
                            <details class="mt-3">
                                <summary class="cursor-pointer text-sm font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 px-3 py-1.5 rounded-lg inline-flex items-center gap-1.5 transition-colors">
                                    <i data-lucide="x-circle" class="w-4 h-4"></i> Batalkan Kelayakan
                                </summary>
                                <form method="POST" action="{{ route('operator.bappeda.rekap-kota.batal-layak', $item->id) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                            Alasan Pembatalan <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="alasan_pembatalan" rows="2" required minlength="5" maxlength="500"
                                                class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-red-500"
                                                placeholder="Contoh: Salah pilih usulan, seharusnya masuk kategori lain..."></textarea>
                                    </div>
                                    <button type="submit" class="w-full sm:w-auto rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-6 py-2 transition shadow-sm">
                                        Konfirmasi Pembatalan
                                    </button>
                                </form>
                            </details>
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