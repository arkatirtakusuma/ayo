<x-layouts.operator title="Detail Kamus — AYO" active-menu="kamus">
    <div class="mb-6">
        <a href="{{ route('operator.bappeda.kamus.index') }}" class="text-sm text-primary-600 hover:underline mb-2 inline-flex items-center gap-1">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Kamus
        </a>
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $item->nama_item }}</h1>
                <p class="text-sm text-slate-500">
                    Kode: <span class="font-mono font-bold text-slate-700 dark:text-slate-300">{{ $item->kode }}</span> · 
                    Kategori: <span class="font-semibold">{{ $item->kategori?->kode_kategori }} - {{ $item->kategori?->nama_kategori }}</span>
                </p>
            </div>
            <span class="text-xs font-semibold px-3 py-1 rounded-full {{ $item->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                {{ $item->aktif ? 'Aktif' : 'Non-Aktif' }}
            </span>
        </div>
        @if ($item->kode_konsep)
        <div class="mt-6">
            <a href="{{ route('operator.bappeda.kamus-tahun.timeline', $item->id) }}"
            class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 px-3 py-2 text-sm font-semibold transition">
                <i data-lucide="history" class="w-4 h-4"></i> Lihat Timeline
            </a>
        </div>
        @endif
    </div>

    <div class="grid md:grid-cols-3 gap-6">
        {{-- Kolom Kiri: Detail Informasi --}}
        <div class="md:col-span-2 space-y-4">
            {{-- Definisi Operasional (Mendukung List) --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Definisi Operasional</h3>
                <div class="text-sm text-slate-900 dark:text-white leading-relaxed wysiwyg-content">
                    {!! $item->definisi_operasional ?: '<span class="text-slate-400 italic">-</span>' !!}
                </div>
            </div>

            {{-- Syarat & Ketentuan (Mendukung List) --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Syarat & Ketentuan</h3>
                <div class="text-sm text-slate-900 dark:text-white leading-relaxed wysiwyg-content">
                    {!! $item->syarat_ketentuan ?: '<span class="text-slate-400 italic">-</span>' !!}
                </div>
            </div>
            
            {{-- Harga Satuan --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Harga Satuan</h3>
                <div class="text-sm text-slate-900 dark:text-white">
                    @if($item->harga_satuan_teks)
                        {{-- Jika ada teks, tampilkan teks tersebut (mendukung enter/line break) --}}
                        <div class="whitespace-pre-line">{!! nl2br(e($item->harga_satuan_teks)) !!}</div>
                    @elseif($item->harga_satuan_min || $item->harga_satuan_max)
                        {{-- Jika berupa angka --}}
                        <p class="font-medium">
                            Rp {{ number_format($item->harga_satuan_min ?? 0, 0, ',', '.') }} 
                            - 
                            Rp {{ number_format($item->harga_satuan_max ?? 0, 0, ',', '.') }}
                            <span class="text-slate-500 text-xs">/ {{ $item->satuan ?? 'unit' }}</span>
                        </p>
                    @else
                        <span class="text-slate-400 italic">Belum diatur</span>
                    @endif
                </div>
            </div>

            {{-- Kewenangan & SKPD --}}
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Kewenangan & SKPD Pengampu</h3>
                <div class="space-y-3">
                    @forelse($item->kriteria as $krit)
                        <div class="p-3 bg-slate-50 dark:bg-white/5 rounded-lg border border-slate-100 dark:border-white/5">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-primary-100 text-primary-800 dark:bg-primary-500/20 dark:text-primary-300">
                                    {{ $krit->kewenangan_hasil?->value ?? $krit->kewenangan_hasil }}
                                </span>
                                <span class="text-xs font-semibold text-slate-900 dark:text-white">
                                    {{ $krit->nama_kriteria }}
                                </span>
                            </div>
                            @if($krit->skpdPelaksana)
                                <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">
                                    <strong>SKPD:</strong> {{ $krit->skpdPelaksana->nama }}
                                </p>
                            @endif
                            @if($krit->catatan)
                                <p class="text-[10px] text-slate-500 mt-1 italic">{{ $krit->catatan }}</p>
                            @endif
                        </div>
                    @empty
                        <span class="text-sm text-slate-400 italic">Belum diatur kewenangannya.</span>
                    @endforelse
                </div>
            </div>
        </div>
        
        {{-- Kolom Kanan: Statistik & Info Tambahan --}}
        <div class="space-y-4">
            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-4">Statistik Penggunaan</h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-slate-600 dark:text-slate-400">Tahun Ini ({{ $item->tahun_kamus }})</span>
                        <span class="text-lg font-bold text-primary-600 dark:text-primary-400">{{ $penggunaanTahunIni }} <span class="text-xs font-normal text-slate-500">Usulan</span></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-slate-600 dark:text-slate-400">Total Sepanjang Masa</span>
                        <span class="text-lg font-bold text-slate-900 dark:text-white">{{ $totalPenggunaan }} <span class="text-xs font-normal text-slate-500">Usulan</span></span>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-4">Info Sistem</h3>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Status Perubahan</span>
                        <span class="font-semibold text-slate-900 dark:text-white">{{ $item->status_perubahan }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">AI Embedding</span>
                        <span class="font-semibold {{ $item->embedding_updated_at ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $item->embedding_updated_at ? 'Sudah Dibuat' : 'Belum Dibuat' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.operator>