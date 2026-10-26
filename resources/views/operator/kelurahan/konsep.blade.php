<x-layouts.operator title="Konsep {{ label_kelurahan() }} — AYO" active-menu="konsep">

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="error" class="mb-4">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </x-alert>
    @endif

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Konsep {{ label_kelurahan() }} (Form 1)</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Tema utama dan konsep pembangunan per {{ label_kelurahan_lower() }} — {{ auth()->user()->wilayah?->nama }}.
        </p>
    </div>

    {{-- Permintaan Perbaikan --}}
    @if ($permintaanAktif->isNotEmpty())
        <div class="mb-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 rounded-xl p-4">
            <div class="flex items-start gap-3 mb-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                    Ada {{ $permintaanAktif->count() }} permintaan perbaikan dari {{ strtolower(label_wilayah()) }}.
                </h3>
            </div>
            <div class="space-y-2">
                @foreach ($permintaanAktif as $p)
                    <div class="bg-white dark:bg-[#16171C] rounded-lg p-3 border border-amber-200 dark:border-amber-500/20">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div class="text-xs font-semibold text-slate-900 dark:text-white">{{ $p->jenis->label() }}</div>
                            <span class="text-[10px] font-medium text-amber-700 dark:text-amber-400">{{ $p->status->label() }}</span>
                        </div>
                        <p class="text-xs text-slate-700 dark:text-slate-300 mb-1">{{ $p->alasan }}</p>
                        @if ($p->saran)
                            <p class="text-[11px] text-slate-600 dark:text-slate-400 italic mb-2">Saran: {{ $p->saran }}</p>
                        @endif
                        <p class="text-[10px] text-slate-500 dark:text-slate-500 mb-2">
                            {{ $p->peminta?->name }} · {{ $p->diminta_pada->format('d M Y') }}
                        </p>
                        @if ($p->status->value === 'MENUNGGU')
                            <form method="POST" action="{{ route('operator.kelurahan.konsep.tanggapi', $p->id) }}">
                                @csrf
                                <input type="hidden" name="aksi" value="proses">
                                <button type="submit" class="text-[11px] font-semibold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg transition">
                                    Mulai Perbaikan
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('operator.kelurahan.konsep.tanggapi', $p->id) }}" class="flex flex-col gap-2">
                                @csrf
                                <input type="hidden" name="aksi" value="selesai">
                                <input type="text" name="catatan_kelurahan" required maxlength="1000"
                                       placeholder="Catatan: apa yang sudah diperbaiki..."
                                       class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-xs px-2 py-1.5 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500">
                                <button type="submit" class="self-end text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg transition">
                                    Tandai Selesai
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ============ TEMA UTAMA (form submit terpisah) ============ --}}
    <form method="POST" action="{{ route('operator.kelurahan.konsep.simpan') }}" class="mb-4">
        @csrf
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Tema Utama {{ label_kelurahan() }}</h2>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold bg-primary-600 hover:bg-primary-700 text-white px-3 py-2 rounded-lg transition">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    Simpan Tema
                </button>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Tema Utama <span class="text-red-500">*</span>
                    </label>
                    <textarea name="tema_utama" rows="3" required minlength="20" maxlength="2000"
                              class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20"
                              placeholder="Contoh: Kelurahan Wisata Rakyat yang mengutamakan keberlanjutan...">{{ old('tema_utama', $konsep?->tema_utama) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                        Lokasi Prioritas Utama <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="lokasi_prioritas_utama" required maxlength="1000"
                           value="{{ old('lokasi_prioritas_utama', $konsep?->lokasi_prioritas_utama) }}"
                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20"
                           placeholder="Contoh: Jalur Riverside, Desa Budaya, Kampung Wisata Hijau, dll">
                </div>
            </div>
        </div>
    </form>

    {{-- ============ KONSEP KAMPUNG (CRUD per item) ============ --}}
    <div x-data="konsepKampung" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Konsep {{ label_kampung() }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ $konsep?->kampung->count() ?? 0 }} {{ label_kampung_lower() }} terdaftar
                </p>
            </div>
            <button type="button" x-on:click="openTambah()"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold bg-primary-600 hover:bg-primary-700 text-white px-3 py-2 rounded-lg transition">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                Tambah {{ label_kampung() }}
            </button>
        </div>

        @if (! $konsep || $konsep->kampung->isEmpty())
            <div class="text-center py-8 border-2 border-dashed border-slate-200 dark:border-white/10 rounded-lg">
                <i data-lucide="folder-open" class="w-10 h-10 text-slate-300 dark:text-white/20 mx-auto mb-2"></i>
                <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada konsep {{ label_kampung_lower() }}.</p>
                <p class="text-xs text-slate-400 dark:text-slate-500">Klik "Tambah {{ label_kampung() }}" untuk menambahkan.</p>
            </div>
        @else
        <div class="space-y-2">
            @foreach ($konsep->kampung as $k)
                @php
                    $editJson = json_encode(
                        [
                            'id' => $k->id,
                            'nama_kampung' => $k->nama_kampung,
                            'konsep_pembangunan' => $k->konsep_pembangunan,
                            'lokasi_prioritas' => $k->lokasi_prioritas,
                        ],
                        JSON_HEX_APOS
                    );
                    $hapusJson = json_encode(
                        ['id' => $k->id, 'nama_kampung' => $k->nama_kampung],
                        JSON_HEX_APOS
                    );
                @endphp
                <div class="p-3 rounded-lg border border-slate-200 dark:border-white/5 hover:border-primary-300 dark:hover:border-primary-500/30 bg-slate-50 dark:bg-white/[0.02] transition">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-sm text-slate-900 dark:text-white">{{ $k->nama_kampung }}</div>
                            @if ($k->konsep_pembangunan)
                                <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">{{ $k->konsep_pembangunan }}</p>
                            @endif
                            @if ($k->lokasi_prioritas)
                                <p class="text-[11px] text-slate-500 dark:text-slate-500 mt-1">📍 {{ $k->lokasi_prioritas }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <button type="button"
                                    x-on:click='openEdit({!! $editJson !!})'
                                    title="Edit"
                                    class="p-1.5 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-primary-50 dark:hover:bg-primary-500/10 hover:text-primary-600 dark:hover:text-primary-400 transition">
                                <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button"
                                    x-on:click='openHapus({!! $hapusJson !!})'
                                    title="Hapus"
                                    class="p-1.5 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-400 transition">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @endif

        {{-- ============ MODAL TAMBAH / EDIT ============ --}}
        <div x-show="showModal" x-cloak
             x-on:keydown.escape.window="showModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             style="display: none;">
            <form method="POST" action="{{ route('operator.kelurahan.konsep.kampung.simpan') }}"
                  x-on:click.outside="showModal = false"
                  class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10 overflow-hidden">
                @csrf
                <input type="hidden" name="id_kampung" x-model="formData.id_kampung">

                <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white"
                        x-text="formData.id_kampung ? 'Edit {{ label_kampung() }}' : 'Tambah {{ label_kampung() }}'"></h3>
                    <button type="button" x-on:click="showModal = false"
                            class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/5 transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="p-6 space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Nama {{ label_kampung() }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_kampung" x-model="formData.nama_kampung" required maxlength="150"
                               placeholder="Contoh: Petinggen"
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Konsep Pembangunan</label>
                        <textarea name="konsep_pembangunan" x-model="formData.konsep_pembangunan" rows="3" maxlength="1000"
                                  placeholder="Contoh: Kampung Hijau, Asri, Kreatif dan Mandiri"
                                  class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Lokasi Prioritas</label>
                        <input type="text" name="lokasi_prioritas" x-model="formData.lokasi_prioritas" maxlength="1000"
                               placeholder="Contoh: Kampung Urban Farming dan Riverside"
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex items-center justify-end gap-2 bg-slate-50 dark:bg-white/[0.02]">
                    <button type="button" x-on:click="showModal = false"
                            class="px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-50 dark:hover:bg-white/10 transition">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="!formData.nama_kampung.trim()"
                            :class="formData.nama_kampung.trim() ? 'bg-primary-600 hover:bg-primary-700' : 'bg-slate-300 dark:bg-white/10 cursor-not-allowed'"
                            class="px-4 py-2 text-sm font-semibold text-white rounded-lg transition">
                        <span x-text="formData.id_kampung ? 'Simpan Perubahan' : 'Tambah'"></span>
                    </button>
                </div>
            </form>
        </div>

        {{-- ============ MODAL KONFIRMASI HAPUS ============ --}}
        <div x-show="showHapusModal" x-cloak
             x-on:keydown.escape.window="showHapusModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             style="display: none;">
            <form method="POST" x-bind:action="formData.hapusUrl"
                  x-on:click.outside="showHapusModal = false"
                  class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-md border border-slate-200 dark:border-white/10 overflow-hidden">
                @csrf

                <div class="p-6 text-center">
                    <div class="w-14 h-14 mx-auto rounded-full bg-red-50 dark:bg-red-500/10 flex items-center justify-center mb-4">
                        <i data-lucide="alert-triangle" class="w-7 h-7 text-red-600 dark:text-red-400"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2">Hapus {{ label_kampung() }}?</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400">
                        Anda akan menghapus {{ label_kampung_lower() }}
                        <strong class="text-slate-900 dark:text-white" x-text="'&quot;' + formData.hapusNama + '&quot;'"></strong>.
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex items-center gap-2 bg-slate-50 dark:bg-white/[0.02]">
                    <button type="button" x-on:click="showHapusModal = false"
                            class="flex-1 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-50 dark:hover:bg-white/10 transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 px-4 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 text-white rounded-lg transition">
                        Ya, Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    @php
        $hapusUrlTemplate = route('operator.kelurahan.konsep.kampung.hapus', ['id' => '__ID__']);
    @endphp
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('konsepKampung', () => ({
                showModal: false,
                showHapusModal: false,
                formData: {
                    id_kampung: '',
                    nama_kampung: '',
                    konsep_pembangunan: '',
                    lokasi_prioritas: '',
                    hapusUrl: '',
                    hapusNama: '',
                },
                hapusUrlTemplate: {!! json_encode($hapusUrlTemplate) !!},

                openTambah() {
                    this.formData = { id_kampung: '', nama_kampung: '', konsep_pembangunan: '', lokasi_prioritas: '', hapusUrl: '', hapusNama: '' };
                    this.showModal = true;
                    setTimeout(() => window.lucide && lucide.createIcons(), 50);
                },
                openEdit(k) {
                    this.formData = {
                        id_kampung: k.id,
                        nama_kampung: k.nama_kampung || '',
                        konsep_pembangunan: k.konsep_pembangunan || '',
                        lokasi_prioritas: k.lokasi_prioritas || '',
                        hapusUrl: '',
                        hapusNama: '',
                    };
                    this.showModal = true;
                    setTimeout(() => window.lucide && lucide.createIcons(), 50);
                },
                openHapus(k) {
                    this.formData.hapusUrl = this.hapusUrlTemplate.replace('__ID__', k.id);
                    this.formData.hapusNama = k.nama_kampung;
                    this.showHapusModal = true;
                    setTimeout(() => window.lucide && lucide.createIcons(), 50);
                },
            }));
        });
    </script>
    @endpush

</x-layouts.operator>