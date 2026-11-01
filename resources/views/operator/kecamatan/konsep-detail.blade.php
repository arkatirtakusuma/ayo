<x-layouts.operator title="Detail Konsep — AYO" active-menu="konsep">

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
                <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-500 mb-3">
                        Riwayat Permintaan Perbaikan
                    </h2>
                    <div class="space-y-3">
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
                            @endphp
                            <div class="p-3 rounded-lg border border-slate-200 dark:border-white/10 border-l-4 border-l-{{ $color }}-500 bg-white dark:bg-white/[0.02] shadow-sm">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <div class="text-xs font-semibold text-slate-900 dark:text-white">
                                        {{ $p->jenis->label() }}
                                    </div>
                                    <div class="text-[10px] font-medium text-slate-500 dark:text-slate-400">
                                        {{ $p->status->label() }}
                                    </div>
                                </div>
                                <p class="text-xs text-slate-700 dark:text-slate-300 mb-1">{{ $p->alasan }}</p>
                                @if ($p->saran)
                                    <p class="text-[11px] text-slate-600 dark:text-slate-400 italic mb-1">
                                        Saran: {{ $p->saran }}
                                    </p>
                                @endif
                                <p class="text-[10px] text-slate-500 dark:text-slate-500 mt-1">
                                    Diminta {{ $p->peminta?->name ?? label_wilayah() }} ·
                                    {{ $p->diminta_pada->format('d M Y, H:i') }}
                                </p>

                                @if ($p->catatan_kelurahan)
                                    <div class="mt-2 pt-2 border-t border-{{ $color }}-200 dark:border-{{ $color }}-500/20">
                                        <p class="text-[11px] text-slate-700 dark:text-slate-300">
                                            <strong>Respon {{ label_kelurahan_lower() }}:</strong> {{ $p->catatan_kelurahan }}
                                        </p>
                                    </div>
                                @endif

                                @if ($p->catatan_verifikasi)
                                    <div class="mt-2 pt-2 border-t border-{{ $color }}-200 dark:border-{{ $color }}-500/20">
                                        <p class="text-[11px] text-slate-700 dark:text-slate-300">
                                            <strong>Catatan verifikasi:</strong> {{ $p->catatan_verifikasi }}
                                        </p>
                                        <p class="text-[10px] text-slate-500 dark:text-slate-500 mt-1">
                                            Diverifikasi {{ $p->verifikator?->name ?? label_wilayah() }} ·
                                            {{ $p->diverifikasi_pada?->format('d M Y, H:i') }}
                                        </p>
                                    </div>
                                @endif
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

            @if ($permintaanAktif)
                <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4">
                    <div class="flex items-start gap-2">
                        <i data-lucide="clock" class="w-4 h-4 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-200 mb-1">
                                Permintaan sedang berjalan
                            </h3>
                            <p class="text-xs text-blue-700 dark:text-blue-300">
                                Status: <strong>{{ $permintaanAktif->status->label() }}</strong>.
                                Tunggu {{ label_kelurahan_lower() }} menyelesaikan perbaikan.
                            </p>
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

            {{-- Info: Sudah diverifikasi kecamatan --}}
            @if ($konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN)
                <div class="bg-teal-50 dark:bg-teal-500/10 border border-teal-200 dark:border-teal-500/30 rounded-xl p-4">
                    <div class="flex items-start gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-teal-600 dark:text-teal-400 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-teal-900 dark:text-teal-200 mb-1">
                                Sudah Diverifikasi {{ label_wilayah() }}
                            </h3>
                            <p class="text-xs text-teal-700 dark:text-teal-300">
                                Diverifikasi {{ $konsep->verifikatorKecamatan?->name ?? 'petugas' }}
                                pada {{ $konsep->diverifikasi_kecamatan_pada?->format('d M Y, H:i') ?? '—' }}.
                                Menunggu verifikasi Bappeda.
                            </p>
                            @if ($konsep->catatan_verifikasi_kecamatan)
                                <div class="mt-2 pt-2 border-t border-teal-200 dark:border-teal-500/20">
                                    <p class="text-[11px] text-teal-800 dark:text-teal-200">
                                        <strong>Catatan:</strong> {{ $konsep->catatan_verifikasi_kecamatan }}
                                    </p>
                                </div>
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
            @elseif (! $permintaanAktif && ! $permintaanMenungguVerifikasi)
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