<x-layouts.operator title="Visi & Misi — Bappeda" active-menu="visi-misi">
    
    @push('styles')
        <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
        <style>
            .ql-toolbar.ql-snow { border: none !important; border-bottom: 1px solid #cbd5e1 !important; background-color: transparent !important; }
            .dark .ql-toolbar.ql-snow { border-bottom-color: rgba(255,255,255,0.1) !important; }
            .ql-container.ql-snow { border: none !important; }
            .ql-editor { min-height: 80px !important; }
            .ql-editor ul { list-style-type: disc !important; padding-left: 1.5rem !important; margin-top: 0.5rem !important; margin-bottom: 0.5rem !important; }
            .ql-editor ol { list-style-type: decimal !important; padding-left: 1.5rem !important; margin-top: 0.5rem !important; margin-bottom: 0.5rem !important; }
            .ql-editor li { margin-bottom: 0.25rem !important; display: list-item !important; }
        </style>
    @endpush

    <div x-data="{ 
            modalOpen: false, 
            modalMode: 'create', 
            formAction: '{{ route('operator.bappeda.visi-misi.store') }}',
            formData: { tahun_mulai: {{ $tahunAktif }}, tahun_akhir: {{ $tahunAktif + 4 }}, visi: '', misi: '', tujuan: '', sasaran: '' },
            
            init() {
                this.$nextTick(() => {
                    const toolbar = [['bold', 'italic', 'underline'], [{ 'list': 'ordered'}, { 'list': 'bullet' }], ['clean']];
                    
                    window.quillMisi = new Quill('#editor_misi', { theme: 'snow', modules: { toolbar } });
                    window.quillTujuan = new Quill('#editor_tujuan', { theme: 'snow', modules: { toolbar } });
                    window.quillSasaran = new Quill('#editor_sasaran', { theme: 'snow', modules: { toolbar } });

                    window.quillMisi.on('text-change', () => { this.formData.misi = window.quillMisi.root.innerHTML; });
                    window.quillTujuan.on('text-change', () => { this.formData.tujuan = window.quillTujuan.root.innerHTML; });
                    window.quillSasaran.on('text-change', () => { this.formData.sasaran = window.quillSasaran.root.innerHTML; });
                });
            },

            setQuillContent(data) {
                if (!window.quillMisi) return;
                window.quillMisi.clipboard.dangerouslyPasteHTML(data.misi || '');
                window.quillTujuan.clipboard.dangerouslyPasteHTML(data.tujuan || '');
                window.quillSasaran.clipboard.dangerouslyPasteHTML(data.sasaran || '');
            },

            openCreate() {
                this.modalMode = 'create';
                this.formAction = '{{ route('operator.bappeda.visi-misi.store') }}';
                this.formData = { tahun_mulai: {{ $tahunAktif }}, tahun_akhir: {{ $tahunAktif + 4 }}, visi: '', misi: '', tujuan: '', sasaran: '' };
                this.modalOpen = true;
                this.$nextTick(() => { this.setQuillContent(this.formData); });
            },

            openEdit(vm) {
                this.modalMode = 'edit';
                this.formAction = '/operator/bappeda/visi-misi/' + vm.id;
                this.formData = { tahun_mulai: vm.tahun_mulai, tahun_akhir: vm.tahun_akhir, visi: vm.visi, misi: vm.misi || '', tujuan: vm.tujuan || '', sasaran: vm.sasaran || '' };
                this.modalOpen = true;
                this.$nextTick(() => { this.setQuillContent(this.formData); });
            },

            submitForm(e) {
                if (window.quillMisi) {
                    this.formData.misi = window.quillMisi.root.innerHTML;
                    this.formData.tujuan = window.quillTujuan.root.innerHTML;
                    this.formData.sasaran = window.quillSasaran.root.innerHTML;
                }
            }
         }">

        <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Visi & Misi Daerah</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola Visi, Misi, Tujuan, dan Sasaran beserta periode 5 tahunan.</p>
            </div>
            <button @click="openCreate()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition shadow-sm">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Visi
            </button>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase w-16">No</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase w-32">Periode</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase">Visi</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase">Misi</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase text-right w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse($visiMisis as $index => $vm)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-4 py-4 text-sm font-bold text-slate-500">{{ $index + 1 }}</td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2 py-1 rounded bg-slate-100 dark:bg-white/10 text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $vm->tahun_mulai }} - {{ $vm->tahun_akhir }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="text-sm font-semibold text-slate-900 dark:text-white">{{ $vm->visi }}</div>
                                </td>
                                <td class="px-4 py-4 text-xs text-slate-600 dark:text-slate-400">
                                    <div class="wysiwyg-content line-clamp-3">
                                        {!! $vm->misi ?: '<span class="italic text-slate-400">Belum diisi</span>' !!}
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('operator.bappeda.visi-misi.show', $vm->id) }}" class="inline-block p-1.5 text-slate-500 hover:text-blue-600 transition" title="Lihat Detail">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                    <button @click="openEdit({{ $vm }})" class="p-1.5 text-slate-500 hover:text-primary-600 transition" title="Edit">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </button>
                                    <form action="{{ route('operator.bappeda.visi-misi.destroy', $vm->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus Visi/Misi ini?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-1.5 text-red-500 hover:text-red-700 transition" title="Hapus">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada data Visi & Misi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- MODAL CREATE / EDIT --}}
        <div x-show="modalOpen" class="relative z-50" style="display: none;">
            <div x-show="modalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.outside="modalOpen = false">
                    
                    <div class="sticky top-0 bg-white dark:bg-[#16171C] px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center z-10">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="modalMode === 'create' ? 'Tambah Visi/Misi' : 'Edit Visi/Misi'"></h3>
                        <button @click="modalOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    
                    <form :action="formAction" method="POST" @submit="submitForm($event)" class="p-6 space-y-4">
                        @csrf
                        <template x-if="modalMode === 'edit'">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Mulai <span class="text-red-500">*</span></label>
                                <input type="number" name="tahun_mulai" x-model="formData.tahun_mulai" required min="2000" max="2100"
                                       class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Akhir <span class="text-red-500">*</span></label>
                                <input type="number" name="tahun_akhir" x-model="formData.tahun_akhir" required min="2000" max="2100"
                                       class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Visi <span class="text-red-500">*</span></label>
                            <textarea name="visi" x-model="formData.visi" rows="2" required placeholder="Contoh: Mewujudkan Kota Yogyakarta yang Berbudaya, Maju, dan Sejahtera"
                                      class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition resize-none"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Misi</label>
                            <input type="hidden" name="misi" x-model="formData.misi">
                            <div class="rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] overflow-hidden focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 transition">
                                <div id="editor_misi"></div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tujuan</label>
                            <input type="hidden" name="tujuan" x-model="formData.tujuan">
                            <div class="rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] overflow-hidden focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 transition">
                                <div id="editor_tujuan"></div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Sasaran</label>
                            <input type="hidden" name="sasaran" x-model="formData.sasaran">
                            <div class="rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] overflow-hidden focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 transition">
                                <div id="editor_sasaran"></div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4 gap-2">
                            <button type="button" @click="modalOpen = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-sm transition">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    @endpush
</x-layouts.operator>