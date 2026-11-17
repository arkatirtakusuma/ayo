<x-layouts.operator title="Detail Konsep — Bappeda" active-menu="konsep">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <a href="{{ route('operator.bappeda.konsep') }}"
       class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        Kembali ke Daftar
    </a>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
            Konsep {{ $konsep->wilayah?->nama }}
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            {{ label_wilayah() }} {{ $konsep->wilayah?->induk?->nama }} ·
            Tahun Siklus {{ $konsep->tahun_siklus }} ·
            Status: <span class="font-semibold">{{ $konsep->status->label() }}</span>
        </p>
    </div>

    <div class="grid lg:grid-cols-3 gap-4">

        {{-- KOLOM KIRI --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- ========== TEMA UTAMA ========== --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                    Tema Utama {{ label_kelurahan() }}
                </h2>
                <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content">
                    {!! $konsep->tema_utama ?: '<span class="text-slate-400 italic">— Belum diisi —</span>' !!}
                </div>

                @if ($konsep->lokasi_prioritas_utama)
                    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Lokasi Prioritas {{ label_kelurahan() }}</h2>
                        <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content">
                            {!! $konsep->lokasi_prioritas_utama !!}
                        </div>
                    </div>
                @endif
            </div>

            {{-- ========== KONSEP KAMPUNG ========== --}}
            @if ($konsep->kampung->isNotEmpty())
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                        Konsep {{ label_kampung() }} ({{ $konsep->kampung->count() }})
                    </h2>
                    <div class="space-y-3">
                        @foreach ($konsep->kampung as $k)
                            <div class="p-3 rounded-lg border border-slate-200 dark:border-white/5">
                                <div class="font-semibold text-base text-slate-900 dark:text-white mb-1">
                                    {{ $k->nama_kampung }}
                                </div>

                                {{-- Konsep Pembangunan (Quill HTML) --}}
                                <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content mb-2">
                                    {!! $k->konsep_pembangunan ?: '<span class="text-slate-400 italic">Belum diisi</span>' !!}
                                </div>

                                {{-- Lokasi Prioritas (Quill HTML) --}}
                                @if ($k->lokasi_prioritas)
                                    <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content flex items-start gap-1">
                                        <div>
                                            <span class="font-semibold text-base text-slate-900 dark:text-white mb-1">Lokasi Prioritas</span><br>
                                            {!! $k->lokasi_prioritas !!}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- ========== RIWAYAT PERMINTAAN PERBAIKAN ========== --}}
            @if ($konsep->permintaanPerbaikan->isNotEmpty())
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 mt-6">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-4">
                        Riwayat Permintaan Perbaikan
                    </h2>
                    
                    <div class="relative border-l border-slate-200 dark:border-slate-700 ml-3 space-y-6">
                        @foreach ($konsep->permintaanPerbaikan->sortByDesc('diminta_pada') as $p)
                            @php
                                $color = match ($p->status->value) {
                                    'MENUNGGU' => 'amber',
                                    'SEDANG_DIPERBAIKI' => 'blue',
                                    'DIPERBAIKI' => 'purple',
                                    'SELESAI' => 'emerald',
                                    'DIBATALKAN' => 'slate',
                                    default => 'slate',
                                };
                                $icon = match ($p->status->value) {
                                    'MENUNGGU' => 'clock',
                                    'SEDANG_DIPERBAIKI' => 'edit',
                                    'DIPERBAIKI' => 'send',
                                    'SELESAI' => 'check-circle',
                                    default => 'circle',
                                };
                            @endphp
                            <div class="relative pl-6">
                                {{-- Dot / Ikon Timeline --}}
                                <span class="absolute -left-3 top-1 flex items-center justify-center w-6 h-6 rounded-full bg-{{ $color }}-100 dark:bg-{{ $color }}-500/20 text-{{ $color }}-600 ring-4 ring-white dark:ring-[#16171C]">
                                    <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5"></i>
                                </span>
                                
                                <div class="bg-white dark:bg-white/[0.02] border border-slate-200 dark:border-white/10 rounded-lg p-4 shadow-sm">
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <div class="font-bold text-xs text-slate-900 dark:text-white uppercase tracking-wider">
                                            {{ $p->jenis->label() }}
                                        </div>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-{{ $color }}-100 text-{{ $color }}-700 dark:bg-{{ $color }}-500/20 dark:text-{{ $color }}-400">
                                            {{ $p->status->label() }}
                                        </span>
                                    </div>
                                    
                                    <p class="text-xs text-slate-700 dark:text-slate-300">{{ $p->alasan }}</p>
                                    @if ($p->saran)
                                        <p class="text-[11px] text-slate-600 dark:text-slate-400 italic mt-1 bg-slate-50 dark:bg-white/5 p-1.5 rounded">Saran: {{ $p->saran }}</p>
                                    @endif
                                    
                                    <div class="mt-3 pt-3 border-t border-slate-100 dark:border-white/5 text-[10px] text-slate-500 space-y-1">
                                        <p><i data-lucide="user" class="w-3 h-3 inline mr-1"></i> Diminta: {{ $p->peminta?->name ?? 'Operator' }} ({{ $p->diminta_pada->format('d M Y, H:i') }})</p>
                                        
                                        @if ($p->catatan_kelurahan)
                                            <p class="text-blue-600 dark:text-blue-400">
                                                <i data-lucide="message-square" class="w-3 h-3 inline mr-1"></i> 
                                                Respon {{ label_kelurahan() }}: {{ $p->catatan_kelurahan }}
                                            </p>
                                        @endif

                                        @if ($p->status === \App\Enums\StatusPermintaanKonsep::DIPERBAIKI)
                                            <p class="text-purple-600 dark:text-purple-400 italic">
                                                <i data-lucide="hourglass" class="w-3 h-3 inline mr-1"></i> 
                                                Menunggu verifikasi {{ label_wilayah() }}
                                            </p>
                                        @endif
                                        
                                        @if ($p->catatan_verifikasi)
                                            <p class="text-emerald-600 dark:text-emerald-400">
                                                <i data-lucide="check-circle" class="w-3 h-3 inline mr-1"></i> 
                                                Verifikasi {{ label_wilayah() }}: {{ $p->catatan_verifikasi }} ({{ $p->diverifikasi_pada?->format('d M Y, H:i') ?? '-' }})
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- KOLOM KANAN: info + aksi --}}
        <div class="lg:col-span-1 space-y-4">

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Info</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">{{ label_kelurahan() }}</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right">{{ $konsep->wilayah?->nama }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">{{ label_wilayah() }}</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right">{{ $konsep->wilayah?->induk?->nama }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">Diverifikasi {{ label_wilayah() }}</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right text-xs">
                            {{ $konsep->verifikatorKecamatan?->name ?? '—' }}<br>
                            <span class="text-slate-500">{{ $konsep->diverifikasi_kecamatan_pada?->format('d M Y, H:i') ?? '—' }}</span>
                        </dd>
                    </div>
                    @if ($konsep->catatan_verifikasi_kecamatan)
                        <div class="pt-2 border-t border-slate-100 dark:border-white/5">
                            <dt class="text-slate-500 dark:text-slate-500 text-xs mb-1">Catatan {{ label_wilayah() }}</dt>
                            <dd class="text-xs text-slate-700 dark:text-slate-300 italic">{{ $konsep->catatan_verifikasi_kecamatan }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Permintaan aktif --}}
            @if ($permintaanAktif)
                <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4 mb-4">
                    <div class="flex items-start gap-3">
                        <i data-lucide="info" class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                        <div class="w-full">
                            <h3 class="text-sm font-bold text-blue-900 dark:text-blue-200">Permintaan Perbaikan Berjalan</h3>
                            
                            @if ($permintaanAktif->status === \App\Enums\StatusPermintaanKonsep::DIPERBAIKI)
                                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1">
                                    Status: <strong>{{ $permintaanAktif->status->label() }}</strong>.<br>
                                    {{ label_kelurahan() }} telah selesai memperbaiki.<br>
                                    Saat ini permohonan sudah diajukan ke <strong>{{ label_wilayah() }}</strong> untuk diverifikasi.
                                </p>
                            @else
                                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1">
                                    Status: <strong>{{ $permintaanAktif->status->label() }}</strong>.<br>
                                    Menunggu {{ label_kelurahan_lower() }} menyelesaikan perbaikan.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            {{-- Aksi: Verifikasi Final / Terima Perbaikan --}}
            @if ($bolehVerifikasiFinal)
                <div class="bg-gradient-to-br from-emerald-50 to-teal-50 dark:from-emerald-500/10 dark:to-teal-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4">
                    <div class="flex items-start gap-2 mb-3">
                        <i data-lucide="{{ $isRevisi ? 'check-check' : 'check-circle-2' }}" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-emerald-900 dark:text-emerald-200 mb-1">
                                {{ $isRevisi ? 'Terima Perbaikan' : 'Verifikasi Final' }}
                            </h3>
                            <p class="text-xs text-emerald-700 dark:text-emerald-300">
                                {{ $isRevisi 
                                    ? label_kelurahan() . ' telah mengirim perbaikan. Klik tombol di bawah untuk menyetujui revisi dan menutup permintaan perbaikan.' 
                                    : 'Setujui konsep ini sebagai final. Setelah diverifikasi, konsep tidak bisa diubah.' }}
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('operator.bappeda.konsep.verifikasi-final', $konsep->id) }}" class="space-y-2">
                        @csrf
                        <textarea name="catatan_verifikasi" rows="2" maxlength="1000"
                                  placeholder="{{ $isRevisi ? 'Catatan persetujuan revisi (opsional)...' : 'Catatan verifikasi final (opsional)...' }}"
                                  class="w-full rounded-lg border border-emerald-300 dark:border-emerald-500/30 bg-white dark:bg-white/5 text-xs px-2 py-1.5 text-slate-900 dark:text-white focus:outline-none focus:border-emerald-500"></textarea>
                        <button type="submit"
                                onclick="return confirm('{{ $isRevisi ? 'Terima perbaikan ini dan tutup permintaan?' : 'Verifikasi final? Konsep tidak bisa diubah setelah ini.' }}')"
                                class="w-full text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg transition">
                            {{ $isRevisi ? 'Terima Perbaikan & Finalisasi' : 'Verifikasi Final' }}
                        </button>
                    </form>
                </div>
            @endif

            {{-- Aksi: Minta Perbaikan --}}
            @if ($bolehMintaPerbaikan)
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700 flex items-center gap-2">
                            <i data-lucide="message-square" class="w-4 h-4"></i>
                            Minta Perbaikan
                        </summary>
                        <form method="POST" action="{{ route('operator.bappeda.konsep.minta-perbaikan', $konsep->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Jenis <span class="text-red-500">*</span>
                                </label>
                                <select name="jenis" required
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white">
                                    <option value="">— Pilih —</option>
                                    <option value="TEMA">Tema Utama {{ label_kelurahan() }}</option>
                                    <option value="KAMPUNG">Konsep {{ label_kampung() }}</option>
                                    <option value="LOKASI">Lokasi Prioritas</option>
                                    <option value="LAINNYA">Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Alasan <span class="text-red-500">*</span>
                                </label>
                                <textarea name="alasan" rows="3" required minlength="10" maxlength="1000"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                          placeholder="Jelaskan mengapa perlu diperbaiki..."></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Saran (opsional)</label>
                                <textarea name="saran" rows="2" maxlength="1000"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white"
                                          placeholder="Saran perbaikan..."></textarea>
                            </div>
                            <button type="submit"
                                    class="w-full text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white px-3 py-2 rounded-lg transition">
                                Kirim Permintaan ke {{ label_wilayah() }}
                            </button>
                        </form>
                    </details>
                </div>
            @endif

            {{-- Info: Sudah Final --}}
            @if ($konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA)
                <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4">
                    <div class="flex items-start gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-emerald-900 dark:text-emerald-200 mb-1">Sudah Final</h3>
                            <p class="text-xs text-emerald-700 dark:text-emerald-300">
                                Diverifikasi oleh {{ $konsep->verifikatorBappeda?->name ?? 'Bappeda' }} ·
                                {{ $konsep->diverifikasi_bappeda_pada?->format('d M Y, H:i') ?? '—' }}
                            </p>
                            @if ($konsep->catatan_verifikasi)
                                <p class="text-[11px] text-emerald-800 dark:text-emerald-200 mt-1 italic">
                                    "{{ $konsep->catatan_verifikasi }}"
                                </p>
                            @endif
                            
                            {{-- ✅ Tambahan Info Revisi --}}
                            <div class="mt-3 pt-3 border-t border-emerald-200 dark:border-emerald-500/20 text-[11px] text-emerald-800 dark:text-emerald-200">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline-block mr-1 align-text-bottom"></i>
                                Jika ada revisi, Anda tetap dapat menggunakan menu <strong>Minta Perbaikan</strong> di atas. Form ' . label_kelurahan() . ' akan otomatis terbuka kembali.
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>

</x-layouts.operator>