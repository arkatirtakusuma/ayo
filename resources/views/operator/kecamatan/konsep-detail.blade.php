<x-layouts.operator title="Detail Konsep — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="konsep">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <a href="{{ route('operator.kecamatan.konsep') }}"
       class="inline-flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-400 hover:text-primary-600 dark:hover:text-primary-400 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        Kembali ke Daftar Konsep
    </a>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
            Konsep {{ $konsep->wilayah?->nama }}
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Tahun Siklus {{ $konsep->tahun_siklus }} ·
            Status: {{ $konsep->status->label() }}
        </p>
    </div>

    <div class="grid lg:grid-cols-3 gap-4">

        {{-- KOLOM KIRI --}}
        <div class="lg:col-span-2 space-y-4">

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                    Tema Utama {{ label_kelurahan() }}
                </h2>
                <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content">
                    {!! $konsep->tema_utama ?? '-' !!}
                </div>

                @if ($konsep->lokasi_prioritas_utama)
                    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-white/5">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">Lokasi Prioritas</h2>
                        <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content">
                            {!! $konsep->lokasi_prioritas_utama ?? '-' !!}
                        </div>
                    </div>
                @endif
            </div>

            @if ($konsep->kampung->isNotEmpty())
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-4">
                        Konsep {{ label_kampung() }} ({{ $konsep->kampung->count() }} Konsep)
                    </h2>
                    <div class="space-y-4">
                        @foreach ($konsep->kampung as $k)
                            {{-- Border ditaruh di sini, dengan padding bottom agar ada jarak --}}
                            <div class="pb-4 border-b border-slate-200 dark:border-white/5 last:border-b-0 last:pb-0">
                                
                                <h3 class="font-bold text-sm text-slate-900 dark:text-white mb-2">
                                    Konsep {{ $k->nama_kampung }}
                                </h3>
                                <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content mb-4">
                                    {!! $k->konsep_pembangunan ?: '<span class="text-slate-400 italic">Belum diisi</span>' !!}
                                </div>

                                <h3 class="font-bold text-sm text-slate-900 dark:text-white mb-2">
                                    Lokasi Prioritas {{ $k->nama_kampung }}
                                </h3>
                                <div class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed wysiwyg-content">
                                    {!! $k->lokasi_prioritas ?: '<span class="text-slate-400 italic">Belum diisi</span>' !!}
                                </div>

                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($konsep->permintaanPerbaikan->isNotEmpty())
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 mb-6">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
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
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-{{ $color }}-100 text-{{ $color }}-700">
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
                                            <p class="text-blue-600 dark:text-blue-400"><i data-lucide="message-square" class="w-3 h-3 inline mr-1"></i> Respon {{ label_kelurahan() }}: {{ $p->catatan_kelurahan }}</p>
                                        @endif
                                        @if ($p->catatan_verifikasi)
                                            <p class="text-emerald-600 dark:text-emerald-400"><i data-lucide="check-circle" class="w-3 h-3 inline mr-1"></i> Verifikasi: {{ $p->catatan_verifikasi }} ({{ $p->diverifikasi_pada?->format('d M Y, H:i') ?? '-' }})</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- KOLOM KANAN --}}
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
                        <dt class="text-slate-500 dark:text-slate-500">Status</dt>
                        <dd class="text-slate-900 dark:text-slate-100 text-right">{{ $konsep->status->label() }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-500">{{ label_kampung() }}</dt>
                        <dd class="text-slate-900 dark:text-slate-100">{{ $konsep->kampung->count() }}</dd>
                    </div>
                </dl>
            </div>

            {{-- KOTAK AKSI SIDEBAR KANAN --}}
            @if ($permintaanAktif)
                <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4 mb-4">
                    <div class="flex items-start gap-3">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                        <div class="w-full">
                            <h3 class="text-sm font-bold text-blue-900 dark:text-blue-200">Permintaan Perbaikan Aktif</h3>
                            
                            <div class="mt-2 space-y-2 bg-white/50 dark:bg-black/20 p-3 rounded-lg border border-blue-100 dark:border-blue-500/20">
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-blue-600 dark:text-blue-400">Jenis Revisi</span>
                                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $permintaanAktif->jenis->label() }}</p>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-blue-600 dark:text-blue-400">Alasan / Catatan</span>
                                    <p class="text-xs text-slate-700 dark:text-slate-300">{{ $permintaanAktif->alasan }}</p>
                                </div>
                                @if($permintaanAktif->saran)
                                    <div>
                                        <span class="text-[10px] font-bold uppercase text-blue-600 dark:text-blue-400">Saran</span>
                                        <p class="text-xs text-slate-700 dark:text-slate-300 italic">{{ $permintaanAktif->saran }}</p>
                                    </div>
                                @endif
                                <div class="pt-2 border-t border-blue-100 dark:border-blue-500/20">
                                    <p class="text-[10px] text-slate-500">Diminta oleh: {{ $permintaanAktif->peminta?->name ?? 'Bappeda' }} · {{ $permintaanAktif->diminta_pada->format('d M Y, H:i') }}</p>
                                </div>
                            </div>

                            @if ($permintaanAktif->asal_permintaan === 'BAPPEDA' && $permintaanAktif->status === \App\Enums\StatusPermintaanKonsep::MENUNGGU)
                                <form action="{{ route('operator.kecamatan.konsep.teruskan', $permintaanAktif->id) }}" method="POST" class="mt-3">
                                    @csrf
                                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 rounded-lg text-sm transition shadow-sm">
                                        Teruskan ke {{ label_kelurahan() }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if ($permintaanMenungguVerifikasi)
                <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
                    <div class="flex items-start gap-2 mb-3">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200 mb-1">
                                {{ label_kelurahan() }} sudah kirim perbaikan
                            </h3>
                            <p class="text-xs text-amber-700 dark:text-amber-300">
                                Periksa perubahan konsep di atas, lalu verifikasi untuk menutup permintaan.
                            </p>
                            @if ($permintaanMenungguVerifikasi->catatan_kelurahan)
                                <div class="mt-2 pt-2 border-t border-amber-200 dark:border-amber-500/20">
                                    <p class="text-[11px] text-amber-800 dark:text-amber-200">
                                        <strong>Catatan {{ label_kelurahan_lower() }}:</strong> {{ $permintaanMenungguVerifikasi->catatan_kelurahan }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <form method="POST"
                          action="{{ route('operator.kecamatan.konsep.verifikasi', $permintaanMenungguVerifikasi->id) }}"
                          class="space-y-2">
                        @csrf
                        <textarea name="catatan_verifikasi" rows="2" maxlength="1000"
                                  placeholder="Catatan verifikasi (opsional)..."
                                  class="w-full rounded-lg border border-amber-300 dark:border-amber-500/30 bg-white dark:bg-white/5 text-xs px-2 py-1.5 text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-200"></textarea>
                        <button type="submit"
                                class="w-full text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg transition">
                            Verifikasi & Tutup
                        </button>
                    </form>
                </div>
            @endif

            {{-- Card Verifikasi Kecamatan (jika boleh) --}}
            @if ($bolehVerifikasiKecamatan ?? false)
                <div class="bg-gradient-to-br from-teal-50 to-emerald-50 dark:from-teal-500/10 dark:to-emerald-500/10 border border-teal-200 dark:border-teal-500/30 rounded-xl p-4">
                    <div class="flex items-start gap-2 mb-3">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-teal-600 dark:text-teal-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-teal-900 dark:text-teal-200 mb-1">
                                Verifikasi & Teruskan ke Bappeda
                            </h3>
                            <p class="text-xs text-teal-700 dark:text-teal-300">
                                Konsep sudah disepakati forum. Periksa dan teruskan ke Bappeda untuk verifikasi final.
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('operator.kecamatan.konsep.verifikasi-konsep', $konsep->id) }}" class="space-y-2">
                        @csrf
                        <textarea name="catatan_verifikasi_kecamatan" rows="2" maxlength="1000"
                                  placeholder="Catatan verifikasi (opsional)..."
                                  class="w-full rounded-lg border border-teal-300 dark:border-teal-500/30 bg-white dark:bg-white/5 text-xs px-2 py-1.5 text-slate-900 dark:text-white focus:outline-none focus:border-teal-500 focus:ring-1 focus:ring-teal-200"></textarea>
                        <button type="submit"
                                class="w-full text-xs font-semibold bg-teal-600 hover:bg-teal-700 text-white px-3 py-2 rounded-lg transition">
                            Verifikasi & Teruskan ke Bappeda
                        </button>
                    </form>
                </div>
            @endif

            {{-- KONDISI 1: Konsep sudah final di Bappeda --}}
            @if ($konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA)
            <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4 mb-4">
                <div class="flex items-start gap-3">
                    <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                    <div>
                        <h3 class="text-sm font-bold text-emerald-900 dark:text-emerald-200">Konsep Telah Final</h3>
                        <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1">
                            Konsep ini telah disetujui final oleh Bappeda pada 
                            {{ $konsep->diverifikasi_bappeda_pada?->format('d M Y, H:i') ?? '-' }} WIB.
                        </p>
                        
                        {{-- Info Jalur Darurat digabung ke sini --}}
                        <div class="mt-3 pt-3 border-t border-emerald-200 dark:border-emerald-500/20 text-[11px] text-emerald-800 dark:text-emerald-300">
                            <i data-lucide="info" class="w-3.5 h-3.5 inline-block mr-1 align-text-bottom"></i>
                            Jika ada perubahan mendesak, perbaikan hanya bisa dilakukan melalui <strong>jalur darurat Bappeda</strong>.
                        </div>
                    </div>
                </div>
            </div>

            {{-- KONDISI 2: Konsep masih di meja Kecamatan (menunggu Bappeda) --}}
            @elseif ($konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN && !$permintaanAktif && !$permintaanMenungguVerifikasi)
                <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4 mb-4">
                    <div class="flex items-start gap-3">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h3 class="text-sm font-bold text-emerald-900 dark:text-emerald-200">Sudah Diverifikasi {{ label_wilayah_lower() }}</h3>
                            <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1">
                                Diverifikasi {{ $konsep->verifikatorKecamatan?->name ?? 'Operator' }} pada {{ $konsep->diverifikasi_kecamatan_pada?->format('d M Y, H:i') }}. Menunggu verifikasi Bappeda.
                            </p>
                            @if($konsep->catatan_verifikasi_kecamatan)
                                <p class="text-[10px] text-emerald-700 dark:text-emerald-400 mt-2 italic">Catatan: {{ $konsep->catatan_verifikasi_kecamatan }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if ($bolehMintaPerbaikan)
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <details>
                        <summary class="cursor-pointer text-sm font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300 flex items-center gap-2">
                            <i data-lucide="message-square" class="w-4 h-4"></i>
                            Minta Perbaikan
                        </summary>

                        <form method="POST" action="{{ route('operator.kecamatan.konsep.minta', $konsep->id) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Jenis <span class="text-red-500">*</span>
                                </label>
                                <select name="jenis" required
                                        class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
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
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20"
                                          placeholder="Jelaskan mengapa perlu diperbaiki..."></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Saran (opsional)
                                </label>
                                <textarea name="saran" rows="2" maxlength="1000"
                                          class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20"
                                          placeholder="Saran perbaikan..."></textarea>
                            </div>
                            <button type="submit"
                                    class="w-full rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 transition">
                                Kirim Permintaan
                            </button>
                        </form>
                    </details>
                </div>
            @elseif (! $permintaanAktif && ! $permintaanMenungguVerifikasi && $konsep->status !== \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA)
                <div class="bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/5 rounded-xl p-4">
                    <div class="flex items-start gap-2">
                        <i data-lucide="info" class="w-4 h-4 text-slate-500 dark:text-slate-400 flex-shrink-0 mt-0.5"></i>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            @if ($konsep->status === \App\Enums\StatusKonsep::DRAFT)
                                Konsep masih berstatus <strong>Draft</strong>. {{ label_kelurahan() }} harus menyelesaikan dan menyepakati di forum dulu sebelum bisa dimintakan perbaikan.
                            @elseif ($konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN)
                                Konsep sudah <strong>diverifikasi {{ label_wilayah_lower() }}</strong>. Perubahan hanya bisa lewat jalur Bappeda atau darurat.
                            @elseif ($konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA)
                                Konsep sudah <strong>final</strong> (diverifikasi Bappeda). Perubahan hanya bisa lewat jalur darurat Bappeda.
                            @elseif ($konsep->status === \App\Enums\StatusKonsep::DITOLAK)
                                Konsep <strong>ditolak</strong>. {{ label_kelurahan() }} harus merevisi hingga disepakati forum dulu.
                            @else
                                Konsep tidak dalam status yang bisa dimintakan perbaikan.
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>

</x-layouts.operator>