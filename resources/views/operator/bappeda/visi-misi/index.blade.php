<x-layouts.operator title="Visi & Misi — Bappeda" activeMenu="visi-misi">
    
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
        <style> 
            .ts-dropdown { z-index: 9999 !important; } 
            
            /* --- STYLING QUILL --- */
            .ql-toolbar.ql-snow {
                border: none !important;
                border-bottom: 1px solid #e2e8f0 !important; 
                background-color: #f8fafc !important;
            }
            .ql-container.ql-snow {
                border: none !important;
                font-family: inherit !important;
                font-size: 14px !important;
                background-color: transparent !important;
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

            /* --- AUTO RESIZE TEXTAREA --- */
            .auto-resize {
                resize: none; /* Matikan handle resize bawaan browser */
                overflow: hidden; /* Sembunyikan scrollbar */
                min-height: 42px; /* Tinggi minimum seperti input biasa */
            }
        </style>
    @endpush

    <div x-data="visiMisiManager()" x-init="init()">
        
        {{-- HEADER --}}
        <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Visi, Misi, Tujuan & Sasaran</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola hierarki RPJMD.</p>
            </div>
            
            <div class="flex items-center gap-3">
                {{-- YEAR SELECTOR --}}
                <div class="flex items-center gap-2">
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400">Periode:</label>
                    <select onchange="(() => { const u = new URL(window.location.href); u.searchParams.set('tahun', this.value); window.location.href = u.toString(); })()"
                            class="rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#16171C] text-sm px-3 py-2 text-slate-900 dark:text-white">
                        @forelse($periodeTersedia as $p)
                            <option value="{{ $p->tahun_mulai }}" {{ $p->tahun_mulai == $filterTahun ? 'selected' : '' }}>
                                {{ $p->tahun_mulai }} - {{ $p->tahun_akhir }}
                            </option>
                        @empty
                            <option value="{{ $tahunAktif }}" selected>Belum ada periode</option>
                        @endforelse
                    </select>
                </div>

                <button @click="openCreateModal()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Data
                </button>
            </div>
        </div>

        {{-- ALERTS --}}
        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif
        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 rounded-xl text-sm text-red-800 dark:text-red-400">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- TABEL --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider w-24">Level</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider w-24">Kode</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Nama / Uraian</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider w-32 text-center">Periode</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-right w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse($visiMisis as $vm)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold 
                                        @if($vm->level === 'VISI') bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400
                                        @elseif($vm->level === 'MISI') bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400
                                        @elseif($vm->level === 'TUJUAN') bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400
                                        @else bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 @endif">
                                        {{ $vm->level }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-sm font-mono font-bold text-slate-600 dark:text-slate-400">{{ $vm->kode ?? '-' }}</td>
                                <td class="px-4 py-4">
                                    <a href="{{ route('operator.bappeda.visi-misi.show', $vm->id) }}" class="text-sm font-semibold text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400 transition decoration-transparent hover:decoration-primary-500 underline-offset-4">
                                        {{ $vm->nama }}
                                    </a>
                                    
                                    {{-- Ringkasan Definisi & Keyword di Tabel --}}
                                    @if($vm->definisi_operasional)
                                        <div class="text-[10px] text-slate-500 mt-1 italic">
                                            <i data-lucide="info" class="w-3 h-3 inline mr-1"></i> Def: {{ Str::limit(strip_tags($vm->definisi_operasional), 60) }}
                                        </div>
                                    @endif
                                    @if($vm->keywords)
                                        <div class="text-[10px] text-slate-500 mt-1">
                                            <i data-lucide="tag" class="w-3 h-3 inline mr-1"></i> Keywords: {{ Str::limit($vm->keywords, 60) }}
                                        </div>
                                    @endif

                                    {{-- Info Induk --}}
                                    @if($vm->parents && $vm->parents->count() > 0)
                                        <div class="text-[10px] text-slate-500 mt-1 flex flex-col gap-1">
                                            @foreach($vm->parents as $parent)
                                                <div class="flex items-center gap-1">
                                                    <i data-lucide="corner-down-right" class="w-3 h-3"></i> 
                                                    Induk: {{ $parent->kode ? $parent->kode . '. ' : '' }}{{ \Illuminate\Support\Str::limit($parent->nama, 50) }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif($vm->parent)
                                        <div class="text-[10px] text-slate-500 mt-1 flex items-center gap-1">
                                            <i data-lucide="corner-down-right" class="w-3 h-3"></i> 
                                            Induk: {{ $vm->parent->kode ? $vm->parent->kode . '. ' : '' }}{{ \Illuminate\Support\Str::limit($vm->parent->nama, 50) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-1 rounded bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300 text-xs font-medium">
                                        {{ $vm->tahun_mulai }} - {{ $vm->tahun_akhir }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right space-x-1 whitespace-nowrap">
                                    <button @click="openEditModal({{ json_encode($vm) }}, {{ json_encode($vm->parents->pluck('id')->toArray()) }})" class="p-1.5 text-primary-500 hover:text-primary-700 transition" title="Edit">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </button>
                                    <form action="{{ route('operator.bappeda.visi-misi.destroy', $vm->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus data ini?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-1.5 text-red-500 hover:text-red-700 transition" title="Hapus">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada data Visi/Misi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- MODAL CREATE / EDIT --}}
        <div x-show="modalOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-3xl flex flex-col max-h-[90vh]" @click.outside="modalOpen = false">
                    
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center flex-shrink-0">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="isEdit ? 'Edit Data' : 'Tambah Data'"></h3>
                        <button @click="modalOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    
                    <form method="POST" :action="formAction" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        <template x-if="isEdit">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div class="p-6 overflow-y-auto space-y-4 flex-1">
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Mulai <span class="text-red-500">*</span></label>
                                    <input type="number" name="tahun_mulai" x-model="formData.tahun_mulai" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2 text-slate-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Akhir <span class="text-red-500">*</span></label>
                                    <input type="number" name="tahun_akhir" x-model="formData.tahun_akhir" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2 text-slate-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Level <span class="text-red-500">*</span></label>
                                    <select name="level" x-model="formData.level" required x-ref="selectLevel" class="w-full">
                                        <option value="VISI">VISI</option>
                                        <option value="MISI">MISI</option>
                                        <option value="TUJUAN">TUJUAN</option>
                                        <option value="SASARAN">SASARAN</option>
                                    </select>
                                </div>
                            </div>

                            {{-- PARENT DROPDOWN --}}
                            <div x-show="formData.level !== 'VISI'" x-transition>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Induk (Pilih satu atau lebih) <span class="text-red-500">*</span></label>
                                <select name="parent_ids[]" x-model="formData.parent_ids" x-ref="selectParent" multiple class="w-full">
                                    <option value="">Pilih Induk</option>
                                </select>
                                <p class="text-[10px] text-amber-600 dark:text-amber-400 mt-1.5">
                                    <i data-lucide="info" class="w-3 h-3 inline mr-1"></i>
                                    Hanya menampilkan Induk dengan periode yang sama (<span x-text="formData.tahun_mulai"></span> - <span x-text="formData.tahun_akhir"></span>).
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama / Uraian <span class="text-red-500">*</span></label>
                                <textarea name="nama" x-model="formData.nama" rows="3" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2 text-slate-900 dark:text-white resize-none"></textarea>
                            </div>

                            {{-- DEFINISI OPERASIONAL DENGAN QUILL --}}
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Definisi Operasional (Opsional)
                                </label>
                                <input type="hidden" name="definisi_operasional" x-model="formData.definisi_operasional">
                                <div class="rounded-lg border border-slate-300 dark:border-white/10 bg-white dark:bg-[#0F1014] overflow-hidden focus-within:ring-2 focus-within:ring-primary-500/20 focus-within:border-primary-500 transition-all">
                                    <div x-ref="quillEditor" style="height: 150px;"></div>
                                </div>
                                <p class="text-[10px] text-slate-500 mt-1">Penjelasan panjang. Digunakan AI (Embedding) untuk memahami makna.</p>
                            </div>

                            {{-- KEYWORDS (AUTO RESIZE TEXTAREA) --}}
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Keywords / Kata Kunci (Opsional)
                                </label>
                                <textarea 
                                    name="keywords" 
                                    x-model="formData.keywords" 
                                    x-ref="keywordsInput"
                                    @input="autoResize($event.target)"
                                    x-init="$nextTick(() => autoResize($el))"
                                    rows="1"
                                    placeholder="Contoh: jalan, drainase, banjir, gorong-gorong" 
                                    class="auto-resize w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all"
                                ></textarea>
                                <p class="text-[10px] text-slate-500 mt-1">Pisahkan dengan koma. Digunakan untuk pencocokan langsung (Exact Match).</p>
                            </div>

                        </div>

                        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/5 flex justify-end gap-2 flex-shrink-0 bg-slate-50 dark:bg-white/[0.02] rounded-b-2xl">
                            <button type="button" @click="modalOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-200 hover:bg-slate-300 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition shadow-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
        <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
        <script>
            let quillInstance = null;

            // Fungsi Global untuk Auto-Resize Textarea
            window.autoResize = function(element) {
                element.style.height = 'auto'; // Reset tinggi ke auto
                element.style.height = (element.scrollHeight) + 'px'; // Set tinggi sesuai konten
            }

            function visiMisiManager() {
                return {
                    modalOpen: false,
                    isEdit: false,
                    formAction: '{{ route("operator.bappeda.visi-misi.store") }}',
                    allParents: @json($allParents),
                    
                    formData: { 
                        tahun_mulai: '{{ old("tahun_mulai", $filterTahun) }}', 
                        tahun_akhir: '{{ old("tahun_akhir", $filterTahun + 4) }}', 
                        level: '{{ old("level", "VISI") }}', 
                        parent_ids: @json(old('parent_ids', [])), 
                        nama: '{{ old("nama") }}',
                        definisi_operasional: '{{ old("definisi_operasional") }}',
                        keywords: '{{ old("keywords") }}'
                    },

                    init() {
                        this.$watch('modalOpen', (value) => {
                            if (value) {
                                this.$nextTick(() => {
                                    this.initLevelTomSelect();
                                    this.updateParentOptions();
                                    this.initQuill();
                                    // Memastikan tinggi textarea keywords menyesuaikan saat modal dibuka
                                    if(this.$refs.keywordsInput) {
                                        autoResize(this.$refs.keywordsInput);
                                    }
                                });
                            }
                        });

                        this.$watch('formData.level', () => {
                            if (this.modalOpen) {
                                this.$nextTick(() => { this.updateParentOptions(); });
                            }
                        });

                        this.$watch('formData.tahun_mulai', () => {
                            if (this.modalOpen) {
                                this.$nextTick(() => { this.updateParentOptions(); });
                            }
                        });
                    },

                    initQuill() {
                        const editorEl = this.$refs.quillEditor;
                        if (!editorEl) return;

                        if (!quillInstance) {
                            quillInstance = new Quill(editorEl, {
                                theme: 'snow',
                                modules: {
                                    toolbar: [
                                        ['bold', 'italic', 'underline'],
                                        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                                        ['clean']
                                    ]
                                },
                                placeholder: 'Contoh: Peningkatan kualitas jalan dan lingkungan permukiman...'
                            });

                            quillInstance.on('text-change', () => {
                                let html = quillInstance.root.innerHTML;
                                if (html === '<p><br></p>') html = '';
                                this.formData.definisi_operasional = html;
                            });
                        }

                        if (this.formData.definisi_operasional) {
                            quillInstance.root.innerHTML = this.formData.definisi_operasional;
                        } else {
                            quillInstance.root.innerHTML = '';
                        }
                    },

                    openCreateModal() {
                        this.isEdit = false;
                        this.formAction = '{{ route("operator.bappeda.visi-misi.store") }}';
                        this.formData = { 
                            tahun_mulai: {{ $filterTahun }}, 
                            tahun_akhir: {{ $filterTahun + 4 }}, 
                            level: 'VISI', 
                            parent_ids: [], 
                            nama: '',
                            definisi_operasional: '',
                            keywords: ''
                        };
                        this.modalOpen = true;
                    },

                    openEditModal(vm, parentIds) {
                        this.isEdit = true;
                        this.formAction = '/operator/bappeda/visi-misi/' + vm.id;
                        
                        let ids = Array.isArray(parentIds) ? parentIds.map(String) : [];

                        this.formData = { 
                            tahun_mulai: vm.tahun_mulai, 
                            tahun_akhir: vm.tahun_akhir, 
                            level: vm.level, 
                            parent_ids: ids, 
                            nama: vm.nama,
                            definisi_operasional: vm.definisi_operasional || '',
                            keywords: vm.keywords || ''
                        };
                        this.modalOpen = true;
                    },

                    initLevelTomSelect() {
                        let elLevel = this.$refs.selectLevel;
                        if (elLevel && !elLevel.tomselect) {
                            new TomSelect(elLevel, { allowEmptyOption: false });
                        }
                    },

                    updateParentOptions() {
                        let elParent = this.$refs.selectParent;
                        if (!elParent) return;

                        if (elParent.tomselect) {
                            elParent.tomselect.destroy();
                        }

                        elParent.innerHTML = '';

                        if (this.formData.level === 'VISI') {
                            return; 
                        }

                        let targetLevel = 'VISI';
                        if (this.formData.level === 'TUJUAN') targetLevel = 'MISI';
                        if (this.formData.level === 'SASARAN') targetLevel = 'TUJUAN';

                        let filtered = this.allParents.filter(p => {
                            return p.level === targetLevel && 
                                   p.tahun_mulai == this.formData.tahun_mulai && 
                                   p.tahun_akhir == this.formData.tahun_akhir;
                        });

                        filtered.forEach(p => {
                            let opt = document.createElement('option');
                            opt.value = p.id;
                            opt.textContent = (p.kode ? p.kode + '. ' : '') + p.nama;
                            elParent.appendChild(opt);
                        });

                        new TomSelect(elParent, { 
                            allowEmptyOption: true, 
                            placeholder: 'Pilih satu atau lebih Induk',
                            maxItems: null 
                        });
                        
                        if (this.formData.parent_ids && this.formData.parent_ids.length > 0) {
                            this.$nextTick(() => {
                                if(elParent.tomselect) {
                                    elParent.tomselect.setValue(this.formData.parent_ids);
                                }
                            });
                        }
                    }
                }
            }
        </script>
    @endpush
</x-layouts.operator>