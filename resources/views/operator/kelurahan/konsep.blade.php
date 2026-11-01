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

    {{-- BANNER AJUKAN KE KEMANTREN --}}
    @if($konsep && $konsep->status === \App\Enums\StatusKonsep::DRAFT)
        <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 rounded-xl p-4 mb-6">
            <div class="flex items-start gap-3">
                <i data-lucide="info" class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-200">Konsep masih berstatus Draft</h3>
                    <p class="text-xs text-blue-700 dark:text-blue-300 mt-1 mb-3">
                        Lengkapi Tema Utama dan Konsep Kampung. Jika sudah disepakati di forum, ajukan ke Kemantren untuk diverifikasi.
                    </p>
                    <form method="POST" action="{{ route('operator.kelurahan.konsep.ajukan', $konsep->id) }}">
                        @csrf
                        <button type="submit" onclick="return confirm('Ajukan konsep ke Kemantren? Pastikan sudah disepakati di forum.')" 
                                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                            Ajukan ke Kemantren
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @elseif($konsep && $konsep->status === \App\Enums\StatusKonsep::DISEPAKATI_FORUM)
        <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl p-4 mb-6 flex items-center gap-3">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
            <p class="text-sm font-medium text-emerald-800 dark:text-emerald-300">
                Konsep sudah diajukan ke Kemantren pada {{ $konsep->disepakati_forum_pada?->format('d M Y, H:i') }}. Menunggu verifikasi.
            </p>
        </div>
    @endif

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
    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6 mb-6">
        <form method="POST" action="{{ route('operator.kelurahan.konsep.simpan') }}" id="formKonsepUtama">
            @csrf
            
            <div class="mb-6">
                <label class="block text-sm font-medium text-slate-900 dark:text-white mb-2">Tema Utama Kelurahan</label>
                <input type="hidden" name="tema_utama" id="input_tema_utama" value="{{ old('tema_utama', $konsep->tema_utama ?? '') }}">
                <div id="editor_tema_utama" class="bg-white dark:bg-white/5 min-h-[150px]"></div>
            </div>
        
            <div class="mb-6">
                <label class="block text-sm font-medium text-slate-900 dark:text-white mb-2">Lokasi Prioritas Pembangunan</label>
                <input type="hidden" name="lokasi_prioritas_utama" id="input_lokasi_prioritas" value="{{ old('lokasi_prioritas_utama', $konsep->lokasi_prioritas_utama ?? '') }}">
                <div id="editor_lokasi_prioritas" class="bg-white dark:bg-white/5 min-h-[150px]"></div>
            </div>
        
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-2 rounded-lg transition">Simpan Konsep</button>
        </form>
    </div>

    {{-- ============ KONSEP KAMPUNG (CRUD per item) ============ --}}
    <div x-data="konsepKampung()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl p-6">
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
                    // Gunakan nama kolom database yang benar: konsep_pembangunan & lokasi_prioritas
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
                            
                            {{-- TAMPILKAN HTML DENGAN {!! !!} --}}
                            @if ($k->konsep_pembangunan)
                                <div class="text-xs text-slate-600 dark:text-slate-400 mt-1 wysiwyg-content line-clamp-2">
                                    {!! $k->konsep_pembangunan !!}
                                </div>
                            @endif
                            
                            @if ($k->lokasi_prioritas)
                                <div class="text-[11px] text-slate-500 dark:text-slate-500 mt-1 wysiwyg-content line-clamp-2 flex items-start gap-1">
                                    <i data-lucide="map-pin" class="w-3 h-3 mt-0.5 flex-shrink-0"></i>
                                    <div>{!! $k->lokasi_prioritas !!}</div>
                                </div>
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
                  x-on:submit="syncQuillKampung()"
                  class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-lg border border-slate-200 dark:border-white/10 flex flex-col max-h-[90vh]">
                @csrf
                <input type="hidden" name="id_kampung" x-model="formData.id_kampung">

                {{-- Header --}}
                <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white"
                        x-text="formData.id_kampung ? 'Edit {{ label_kampung() }}' : 'Tambah {{ label_kampung() }}'"></h3>
                    <button type="button" x-on:click="showModal = false"
                            class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/5 transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                {{-- Body (Scrollable) --}}
                <div class="p-6 space-y-4 overflow-y-auto">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Nama {{ label_kampung() }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_kampung" x-model="formData.nama_kampung" required maxlength="150"
                               placeholder="Contoh: Petinggen"
                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 dark:focus:ring-primary-500/20">
                    </div>
                    
                    <div class="mb-3">
                        <label class="block text-xs font-medium mb-1">Tema Utama Kampung</label>
                        <input type="hidden" name="konsep_pembangunan" id="input_tema_kampung">
                        <div id="editor_tema_kampung" class="bg-white dark:bg-white/5 min-h-[100px]"></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="block text-xs font-medium mb-1">Lokasi Prioritas Kampung</label>
                        <input type="hidden" name="lokasi_prioritas" id="input_lokasi_kampung">
                        <div id="editor_lokasi_kampung" class="bg-white dark:bg-white/5 min-h-[100px]"></div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex items-center justify-end gap-2 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl shrink-0">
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
        // Variabel Global untuk Quill Modal
        let quillTemaKampung = null;
        let quillLokasiKampung = null;

        document.addEventListener('DOMContentLoaded', function() {
            // 1. Inisialisasi Quill Form Utama
            const quillTemaUtama = new Quill('#editor_tema_utama', {
                theme: 'snow',
                modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
            });
            const quillLokasiUtama = new Quill('#editor_lokasi_prioritas', {
                theme: 'snow',
                modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
            });

            // Isi konten lama ke Quill Utama
            const valTemaUtama = document.getElementById('input_tema_utama').value;
            if(valTemaUtama) quillTemaUtama.clipboard.dangerouslyPasteHTML(valTemaUtama);

            const valLokasiUtama = document.getElementById('input_lokasi_prioritas').value;
            if(valLokasiUtama) quillLokasiUtama.clipboard.dangerouslyPasteHTML(valLokasiUtama);

            // Sinkronisasi Form Utama
            document.getElementById('formKonsepUtama').addEventListener('submit', function() {
                document.getElementById('input_tema_utama').value = quillTemaUtama.root.innerHTML;
                document.getElementById('input_lokasi_prioritas').value = quillLokasiUtama.root.innerHTML;
            });
        });

        // Fungsi Sinkronisasi Quill Modal (dipanggil Alpine)
        function syncQuillKampung() {
            if (quillTemaKampung && quillLokasiKampung) {
                document.getElementById('input_tema_kampung').value = quillTemaKampung.root.innerHTML;
                document.getElementById('input_lokasi_kampung').value = quillLokasiKampung.root.innerHTML;
            }
        }

        // 2. Inisialisasi Alpine
        document.addEventListener('alpine:init', () => {
            Alpine.data('konsepKampung', () => ({
                showModal: false,
                showHapusModal: false,
                formData: {
                    id_kampung: '',
                    nama_kampung: '',
                    konsep_pembangunan: '', // Gunakan nama kolom database
                    lokasi_prioritas: '',   // Gunakan nama kolom database
                    hapusUrl: '',
                    hapusNama: '',
                },
                hapusUrlTemplate: {!! json_encode($hapusUrlTemplate) !!},

                initQuill() {
                    if (!quillTemaKampung) {
                        quillTemaKampung = new Quill('#editor_tema_kampung', {
                            theme: 'snow',
                            modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
                        });
                        quillLokasiKampung = new Quill('#editor_lokasi_kampung', {
                            theme: 'snow',
                            modules: { toolbar: [ ['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean'] ] }
                        });
                    }
                },

                openTambah() {
                    this.formData = { id_kampung: '', nama_kampung: '', konsep_pembangunan: '', lokasi_prioritas: '', hapusUrl: '', hapusNama: '' };
                    this.showModal = true;
                    
                    setTimeout(() => {
                        this.initQuill();
                        quillTemaKampung.root.innerHTML = '';
                        quillLokasiKampung.root.innerHTML = '';
                        window.lucide && lucide.createIcons();
                    }, 100);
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
                    
                    setTimeout(() => {
                        this.initQuill();
                        quillTemaKampung.clipboard.dangerouslyPasteHTML(k.konsep_pembangunan || '');
                        quillLokasiKampung.clipboard.dangerouslyPasteHTML(k.lokasi_prioritas || '');
                        window.lucide && lucide.createIcons();
                    }, 100);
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