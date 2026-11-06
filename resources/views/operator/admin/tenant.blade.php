<x-layouts.operator title="Manajemen Tenant — SaaS Admin" active-menu="tenant">
    <div x-data="{ 
            modalOpen: false, 
            modalMode: 'create', 
            formAction: '{{ route('admin.tenant.store') }}',
            formData: { nama_pemda: '', domain: '', label_induk: 'Kota', label_wilayah: 'Kecamatan', label_kelurahan: 'Kelurahan', label_kampung: 'Kampung' },
            openCreate() {
                this.modalMode = 'create';
                this.formAction = '{{ route('admin.tenant.store') }}';
                this.formData = { nama_pemda: '', domain: '', label_induk: 'Kota', label_wilayah: 'Kecamatan', label_kelurahan: 'Kelurahan', label_kampung: 'Kampung' };
                this.modalOpen = true;
            },
            openEdit(tenant) {
                this.modalMode = 'edit';
                this.formAction = '/admin/tenant/' + tenant.id;
                this.formData = { 
                    nama_pemda: tenant.nama_pemda, 
                    domain: tenant.domain.replace('.ayo.test', ''), // Hapus suffix untuk edit
                    label_induk: tenant.label_induk, 
                    label_wilayah: tenant.label_wilayah, 
                    label_kelurahan: tenant.label_kelurahan, 
                    label_kampung: tenant.label_kampung 
                };
                this.modalOpen = true;
            }
         }">

        <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Tenant (Pemda)</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola daftar Pemerintah Daerah yang menggunakan layanan AYO SaaS.</p>
            </div>
            <button @click="openCreate()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Pemda
            </button>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- Tabel --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
                        <tr>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Nama Pemda</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Domain</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Terminologi</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @forelse($tenants as $t)
                            <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <td class="px-4 py-4">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $t->nama_pemda }}</div>
                                    <div class="text-[10px] font-mono text-slate-500">{{ $t->kode_tenant }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <a href="http://{{ $t->domain }}" target="_blank" class="text-xs text-primary-600 hover:underline">
                                        {{ $t->domain }}
                                    </a>
                                </td>
                                <td class="px-4 py-4 text-xs text-slate-600 dark:text-slate-400">
                                    {{ $t->label_induk }} / {{ $t->label_wilayah }} / {{ $t->label_kelurahan }} / {{ $t->label_kampung }}
                                </td>
                                <td class="px-4 py-4">
                                    @if($t->aktif)
                                        <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400">Aktif</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right space-x-2 whitespace-nowrap">
                                    
                                    {{-- Tombol Edit --}}
                                    <button @click="openEdit({{ $t }})" class="p-1.5 text-slate-500 hover:text-primary-600 transition" title="Edit">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </button>

                                    {{-- Tombol Toggle Aktif --}}
                                    <form action="{{ route('admin.tenant.toggle', $t->id) }}" method="POST" class="inline-block">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="p-1.5 {{ $t->aktif ? 'text-slate-500 hover:text-amber-600' : 'text-slate-500 hover:text-emerald-600' }} transition" title="{{ $t->aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <i data-lucide="{{ $t->aktif ? 'power' : 'power-circle' }}" class="w-4 h-4"></i>
                                        </button>
                                    </form>

                                    {{-- Tombol Delete --}}
                                    <form action="{{ route('admin.tenant.destroy', $t->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tenant {{ $t->nama_pemda }}? Seluruh data (user, usulan, kamus) akan terhapus permanen dan tidak bisa dikembalikan.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-1.5 text-red-500 hover:text-red-700 transition" title="Hapus">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>

                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada tenant terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- MODAL CREATE / EDIT (Alpine.js) --}}
        <div x-show="modalOpen" class="relative z-50" style="display: none;">
            <div x-show="modalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.outside="modalOpen = false">
                    
                    <div class="sticky top-0 bg-white dark:bg-[#16171C] px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center z-10">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="modalMode === 'create' ? 'Tambah Pemda Baru' : 'Edit Pemda'"></h3>
                        <button @click="modalOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    
                    <form :action="formAction" method="POST" class="p-6 space-y-4">
                        @csrf
                        <template x-if="modalMode === 'edit'">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Pemda <span class="text-red-500">*</span></label>
                                <input type="text" name="nama_pemda" x-model="formData.nama_pemda" required 
                                       placeholder="Contoh: Pemerintah Kota Surabaya"
                                       class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Subdomain <span class="text-red-500">*</span></label>
                                <div class="flex">
                                    <input type="text" name="domain" x-model="formData.domain" required placeholder="surabaya"
                                           class="w-full rounded-l-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition border-r-0">
                                    <span class="inline-flex items-center px-3 rounded-r-lg border border-slate-300 dark:border-white/10 bg-slate-100 dark:bg-white/5 text-xs text-slate-500 font-medium">
                                        .ayo.test
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tipe</label>
                                <select name="label_induk" x-model="formData.label_induk" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                                    <option value="Kota">Kota</option>
                                    <option value="Kabupaten">Kabupaten</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Label Wilayah</label>
                                <select name="label_wilayah" x-model="formData.label_wilayah" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                                    <option value="Kecamatan">Kecamatan</option>
                                    <option value="Kemantren">Kemantren</option>
                                    <option value="Kapanewon">Kapanewon</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Label Kelurahan</label>
                                <select name="label_kelurahan" x-model="formData.label_kelurahan" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                                    <option value="Kelurahan">Kelurahan</option>
                                    <option value="Kalurahan">Kalurahan</option>
                                    <option value="Desa">Desa</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Label Kampung</label>
                                <select name="label_kampung" x-model="formData.label_kampung" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                                    <option value="Kampung">Kampung</option>
                                    <option value="Padukuhan">Padukuhan</option>
                                    <option value="Dusun">Dusun</option>
                                    <option value="Lingkungan">Lingkungan</option>
                                </select>
                            </div>
                        </div>

                        {{-- Form Admin (Hanya muncul saat Create) --}}
                        <template x-if="modalMode === 'create'">
                            <div class="pt-4 border-t border-slate-200 dark:border-white/10 space-y-4 mt-2">
                                <h4 class="text-sm font-bold text-primary-600 dark:text-primary-400">Akun Admin Bappeda Pertama</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Admin <span class="text-red-500">*</span></label>
                                        <input type="text" name="admin_name" required placeholder="Nama Lengkap"
                                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Email Admin <span class="text-red-500">*</span></label>
                                        <input type="email" name="admin_email" required placeholder="admin@pemda.go.id"
                                               class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Password Admin <span class="text-red-500">*</span></label>
                                    <input type="password" name="admin_password" required minlength="6" placeholder="Minimal 6 karakter"
                                           class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                                </div>
                            </div>
                        </template>

                        <div class="flex justify-end pt-4 gap-2">
                            <button type="button" @click="modalOpen = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 rounded-lg transition">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-sm transition">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.operator>