@php
    $authRole = auth()->user()->role;
    
    $prefix = match($authRole) {
        \App\Enums\Role::OP_KECAMATAN => 'operator.kecamatan.user',
        \App\Enums\Role::OP_KELURAHAN => 'operator.kelurahan.user',
        default => 'operator.bappeda.user',
    };
@endphp

{{-- ✅ Embed data kampung untuk JS --}}
<script>
    window.kampungData = {!! json_encode(($kampungs ?? collect())->map(fn($g) => $g->map(fn($k) => ['id' => $k->id, 'nama' => $k->nama])->values())->toArray()) !!};
</script>

<x-layouts.operator title="Manajemen User — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="role">
    <div x-data="userManagement()">
        
        {{-- HEADER --}}
        <div class="mb-6 flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen User & Role</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola akun operator dan warga sesuai kewenangan wilayah Anda.</p>
            </div>
            <button type="button" @click="openCreateModal()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah User
            </button>
        </div>

        @if (session('sukses'))
            <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
        @endif

        {{-- TABEL --}}
        <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
            
            {{-- ✅ HEADER TABEL: Pencarian, Filter, & Reset --}}
            <div class="p-4 border-b border-slate-200 dark:border-white/5 flex flex-col md:flex-row items-center justify-between gap-4">
                
                {{-- Grup Kiri: Pencarian & Filter --}}
                <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto">
                    {{-- Kotak Cari --}}
                    <div class="w-full md:w-80">
                        <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Cari nama / NIK..." class="w-full">
                            <option value=""></option>
                            @foreach($users as $u)
                                <option value="{{ $u->name }}">{{ $u->name }} ({{ $u->nik ?? 'No NIK' }})</option>
                            @endforeach
                        </select>
                    </div>
                    
                    {{-- Kotak Filter Role --}}
                    <div class="w-full md:w-80">
                        <select x-model="filterRole" x-on:change="fetchData" data-searchable-select data-allow-empty="true" data-placeholder="Filter Role" class="w-full">
                            <option value="">Semua Role</option>
                            @foreach($availableRoles as $r)
                                <option value="{{ $r->value }}">{{ $r->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Grup Kanan: Loading & Tombol Reset --}}
                <div class="flex items-center gap-3 w-full md:w-auto justify-end">
                    <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse whitespace-nowrap">Memuat...</div>
                    
                    <button type="button" @click="resetFilters()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 rounded-lg text-sm font-medium transition whitespace-nowrap">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset
                    </button>
                </div>
            </div>
            
            <div id="table-container">
                @include('operator.user._table', ['users' => $users, 'prefix' => $prefix])
            </div>
        </div>

        {{-- ==================== MODAL TAMBAH USER ==================== --}}
        <div x-show="modalOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="modalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.outside="modalOpen = false">
                    <div class="sticky top-0 bg-white dark:bg-[#16171C] px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center z-10">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah User Baru</h3>
                        <button @click="modalOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <form method="POST" action="{{ route($prefix . '.store') }}" class="p-6 space-y-4">
                        @csrf
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">NIK (Opsional)</label>
                                <input type="text" name="nik" maxlength="16" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Email <span class="text-red-500">*</span></label>
                                <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Password <span class="text-red-500">*</span></label>
                                <input type="password" name="password" required minlength="6" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Role <span class="text-red-500">*</span></label>
                            <select name="role" x-model="role" required data-searchable-select data-allow-empty="false" data-placeholder="Pilih Role" class="w-full">
                                <option value=""></option>
                                @foreach($availableRoles as $r)
                                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Field Khusus Warga --}}
                        <template x-if="role === 'WARGA'">
                            <div class="space-y-4 border-t border-slate-100 dark:border-white/5 pt-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Alamat</label>
                                    <input type="text" name="alamat" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">RT</label>
                                        <input type="text" name="rt" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">RW</label>
                                        <input type="text" name="rw" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">No HP</label>
                                        <input type="text" name="no_hp" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                                    </div>
                                </div>
                                {{-- Status Verifikasi Warga Baru --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Status Verifikasi Identitas</label>
                                    <select name="verifikasi_identitas" data-searchable-select data-allow-empty="false" data-placeholder="Pilih Status" class="w-full">
                                        <option value="BELUM">Belum Terverifikasi</option>
                                        <option value="NIK">Terverifikasi via NIK</option>
                                        <option value="OTP">Terverifikasi via OTP</option>
                                    </select>
                                </div>
                            </div>
                        </template>

                        {{-- Wilayah Kelurahan --}}
                        <template x-if="['WARGA', 'OP_KELURAHAN'].includes(role)">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Wilayah ({{ label_kelurahan() }}) <span class="text-red-500">*</span></label>
                                    {{-- ✅ Tambahkan id="create_kelurahan" --}}
                                    <select name="id_wilayah_kelurahan" id="create_kelurahan" data-searchable-select data-allow-empty="false" data-placeholder="Pilih {{ label_kelurahan() }}" class="w-full">
                                        <option value=""></option>
                                        @foreach($availableWilayah as $w)
                                            <option value="{{ $w->id }}">{{ $w->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                
                                {{-- ✅ Dropdown Kampung --}}
                                <div x-show="role === 'WARGA'">
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">{{ label_kampung() }} (Opsional)</label>
                                    <select name="id_kampung" id="create_kampung" class="w-full"></select>
                                </div>
                            </div>
                        </template>

                        {{-- Wilayah Kecamatan --}}
                        <template x-if="role === 'OP_KECAMATAN'">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Wilayah ({{ label_wilayah() }}) <span class="text-red-500">*</span></label>
                                <select name="id_wilayah_kecamatan" data-searchable-select data-allow-empty="false" data-placeholder="Pilih {{ label_wilayah() }}" class="w-full">
                                    <option value=""></option>
                                    @foreach($availableKecamatans ?? [] as $kec)
                                        <option value="{{ $kec->id }}">{{ $kec->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>

                        {{-- SKPD --}}
                        <template x-if="role === 'OP_SKPD'">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Instansi (SKPD) <span class="text-red-500">*</span></label>
                                <select name="id_skpd" data-searchable-select data-allow-empty="false" data-placeholder="Pilih SKPD" class="w-full">
                                    <option value=""></option>
                                    @foreach($availableSkpds ?? [] as $skpd)
                                        <option value="{{ $skpd->id }}">{{ $skpd->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>

                        {{-- Panel BAPPEDA --}}
                        <template x-if="role === 'BAPPEDA'">
                            <div class="space-y-4 mt-2 border-t border-slate-200 dark:border-white/10 pt-4">
                                <div>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="is_koordinator" value="1" x-model="isKoordinator" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                        <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Jadikan sebagai Koordinator Bappeda</span>
                                    </label>
                                </div>
                                <div x-show="!isKoordinator" x-transition>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Wilayah yang Diampu (Bisa lebih dari 1)</label>
                                    <select name="assigned_wilayah[]" multiple data-searchable-select data-allow-empty="true" data-placeholder="Pilih {{ label_kelurahan() }}" class="w-full">
                                        @foreach($availableWilayah as $w)
                                            <option value="{{ $w->id }}">{{ $w->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>

                        <div class="flex justify-end pt-4 gap-2">
                            <button type="button" @click="modalOpen = false" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== MODAL EDIT USER ==================== --}}
        <div x-show="editModalOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.outside="editModalOpen = false">
                    <div class="sticky top-0 bg-white dark:bg-[#16171C] px-6 py-4 border-b border-slate-200 dark:border-white/5 flex justify-between items-center z-10">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit User</h3>
                        <button @click="editModalOpen = false" class="text-slate-500 hover:text-slate-800 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <form method="POST" :action="`{{ route($prefix . '.update', 'ID_PLACEHOLDER') }}`.replace('ID_PLACEHOLDER', editUser.id)" class="p-6 space-y-4">
                        @csrf @method('PUT')
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                                <input type="text" name="name" x-model="editUser.name" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">NIK</label>
                                <input type="text" name="nik" x-model="editUser.nik" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Email <span class="text-red-500">*</span></label>
                            <input type="email" name="email" x-model="editUser.email" required class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Role <span class="text-red-500">*</span></label>
                            <select name="role" x-model="editUser.role" required data-searchable-select data-allow-empty="false" data-placeholder="Pilih Role" class="w-full">
                                <option value=""></option>
                                @foreach($availableRoles as $r)
                                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Field Khusus Warga --}}
                        <template x-if="editUser.role === 'WARGA'">
                            <div class="space-y-4 border-t border-slate-100 dark:border-white/5 pt-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Alamat</label>
                                    <input type="text" name="alamat" x-model="editUser.alamat" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">RT</label>
                                        <input type="text" name="rt" x-model="editUser.rt" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">RW</label>
                                        <input type="text" name="rw" x-model="editUser.rw" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">No HP</label>
                                        <input type="text" name="no_hp" x-model="editUser.no_hp" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                                    </div>
                                </div>
                                {{-- Status Verifikasi Warga --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Status Verifikasi Identitas</label>
                                    <select name="verifikasi_identitas" x-model="editUser.verifikasi_identitas" data-searchable-select data-allow-empty="false" data-placeholder="Pilih Status Verifikasi" class="w-full">
                                        <option value=""></option>
                                        <option value="BELUM">Belum Terverifikasi</option>
                                        <option value="NIK">Terverifikasi via NIK</option>
                                        <option value="OTP">Terverifikasi via OTP</option>
                                    </select>
                                </div>
                            </div>
                        </template>

                        {{-- Wilayah Kelurahan --}}
                        <template x-if="['WARGA', 'OP_KELURAHAN'].includes(editUser.role)">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Wilayah ({{ label_kelurahan() }})</label>
                                    {{-- ✅ Tambahkan id="edit_kelurahan" --}}
                                    <select name="id_wilayah_kelurahan" id="edit_kelurahan" x-model="editUser.id_wilayah" data-searchable-select data-allow-empty="false" data-placeholder="Pilih {{ label_kelurahan() }}" class="w-full">
                                        <option value=""></option>
                                        @foreach($availableWilayah as $w)
                                            <option value="{{ $w->id }}">{{ $w->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                
                                {{-- ✅ Dropdown Kampung --}}
                                <div x-show="editUser.role === 'WARGA'">
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">{{ label_kampung() }} (Opsional)</label>
                                    <select name="id_kampung" id="edit_kampung" class="w-full"></select>
                                </div>
                            </div>
                        </template>

                        {{-- Wilayah Kecamatan --}}
                        <template x-if="editUser.role === 'OP_KECAMATAN'">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Wilayah ({{ label_wilayah() }})</label>
                                <select name="id_wilayah_kecamatan" x-model="editUser.id_wilayah" data-searchable-select data-allow-empty="false" data-placeholder="Pilih {{ label_wilayah() }}" class="w-full">
                                    <option value=""></option>
                                    @foreach($availableKecamatans ?? [] as $kec)
                                        <option value="{{ $kec->id }}">{{ $kec->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>

                        {{-- SKPD --}}
                        <template x-if="editUser.role === 'OP_SKPD'">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Instansi (SKPD)</label>
                                <select name="id_skpd" x-model="editUser.id_skpd" data-searchable-select data-allow-empty="false" data-placeholder="Pilih SKPD" class="w-full">
                                    <option value=""></option>
                                    @foreach($availableSkpds ?? [] as $skpd)
                                        <option value="{{ $skpd->id }}">{{ $skpd->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>

                        {{-- Panel BAPPEDA (Edit) --}}
                        <template x-if="editUser.role === 'BAPPEDA'">
                            <div class="space-y-4 mt-2 border-t border-slate-200 dark:border-white/10 pt-4">
                                <div>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="is_koordinator" value="1" x-model="editUser.is_koordinator" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                        <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Jadikan sebagai Koordinator Bappeda</span>
                                    </label>
                                </div>
                                <div x-show="!editUser.is_koordinator" x-transition>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Wilayah yang Diampu (Bisa lebih dari 1)</label>
                                    <select name="assigned_wilayah[]" multiple x-model="editUser.assigned_wilayah" data-searchable-select data-allow-empty="true" data-placeholder="Pilih {{ label_kelurahan() }}" class="w-full">
                                        @foreach($availableWilayah as $w)
                                            <option value="{{ $w->id }}">{{ $w->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>
                        
                        <div class="pt-4 border-t border-slate-100 dark:border-white/5">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Reset Password <span class="text-slate-400 font-normal">(Kosongkan jika tidak diubah)</span></label>
                            <input type="password" name="password" minlength="6" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5 text-slate-900 dark:text-white">
                        </div>
                        
                        <div class="flex justify-end pt-4 gap-2">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 rounded-lg">Batal</button>
                            <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-sm">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== MODAL DETAIL USER ==================== --}}
        <div x-show="detailModalOpen" x-cloak class="relative z-50" style="display: none;">
            <div x-show="detailModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl border border-slate-200 dark:border-white/10 w-full max-w-lg" @click.outside="detailModalOpen = false">
                    <div class="p-6">
                        <div class="text-center mb-6">
                            <div class="w-20 h-20 mx-auto bg-gradient-to-br from-primary-500 to-indigo-600 rounded-full flex items-center justify-center text-white text-2xl font-bold mb-4 shadow-lg shadow-primary-500/30">
                                <span x-text="detailUser.name ? detailUser.name.substring(0,2).toUpperCase() : '??'"></span>
                            </div>
                            <h3 class="text-xl font-bold text-slate-900 dark:text-white" x-text="detailUser.name"></h3>
                            <p class="text-sm text-slate-500" x-text="detailUser.email"></p>
                        </div>
                        
                        <div class="space-y-4 bg-slate-50 dark:bg-white/5 p-5 rounded-xl border border-slate-100 dark:border-white/5">
                            
                            {{-- NIK & No HP (Tampil untuk semua role jika ada datanya) --}}
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <div class="text-[10px] text-slate-500 uppercase font-semibold">NIK</div>
                                    <div class="text-sm font-medium text-slate-800 dark:text-slate-200" x-text="detailUser.nik || '-'"></div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-500 uppercase font-semibold">No. HP</div>
                                    <div class="text-sm font-medium text-slate-800 dark:text-slate-200" x-text="detailUser.no_hp || '-'"></div>
                                </div>
                            </div>

                            {{-- Alamat & RT/RW (Tampil jika ada isinya) --}}
                            <template x-if="detailUser.alamat || detailUser.rt || detailUser.rw">
                                <div>
                                    <div class="text-[10px] text-slate-500 uppercase font-semibold">Alamat & RT/RW</div>
                                    <div class="text-sm font-medium text-slate-800 dark:text-slate-200" x-text="(detailUser.alamat || '-') + (detailUser.rt || detailUser.rw ? ' (RT ' + (detailUser.rt || '-') + ' / RW ' + (detailUser.rw || '-') + ')' : '')"></div>
                                </div>
                            </template>

                            {{-- ✅ Info Kampung --}}
                            <template x-if="detailUser.kampung_nama && detailUser.kampung_nama !== '-'">
                                <div>
                                    <div class="text-[10px] text-slate-500 uppercase font-semibold">{{ label_kampung() }}</div>
                                    <div class="text-sm font-medium text-slate-800 dark:text-slate-200" x-text="detailUser.kampung_nama"></div>
                                </div>
                            </template>

                            {{-- SEBARIS: Verifikasi, Role, Status --}}
                            <div class="grid grid-cols-3 gap-2 border-y border-slate-200 dark:border-white/10 py-3 my-2">
                                
                                {{-- Kolom 1: Verifikasi (Khusus Warga) --}}
                                <div>
                                    <template x-if="detailUser.role === 'WARGA'">
                                        <div>
                                            <div class="text-[9px] text-slate-500 uppercase font-semibold mb-1">Verifikasi</div>
                                            <div class="text-xs font-bold text-emerald-600" x-text="detailUser.verifikasi_identitas || 'BELUM'"></div>
                                        </div>
                                    </template>
                                    <template x-if="detailUser.role !== 'WARGA'">
                                        <div>
                                            <div class="text-[9px] text-slate-500 uppercase font-semibold mb-1">Verifikasi</div>
                                            <div class="text-xs text-slate-400">—</div>
                                        </div>
                                    </template>
                                </div>

                                {{-- Kolom 2: Role --}}
                                <div>
                                    <div class="text-[9px] text-slate-500 uppercase font-semibold mb-1">Role Akses</div>
                                    <div>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-primary-100 text-primary-700 dark:bg-primary-500/20 dark:text-primary-300" x-text="detailUser.role"></span>
                                    </div>
                                </div>

                                {{-- Kolom 3: Status --}}
                                <div>
                                    <div class="text-[9px] text-slate-500 uppercase font-semibold mb-1">Status</div>
                                    <div class="text-xs font-bold" :class="detailUser.aktif ? 'text-emerald-600' : 'text-red-600'" x-text="detailUser.aktif ? 'Aktif' : 'Non-Aktif'"></div>
                                </div>
                            </div>

                            {{-- Baris Bawah: Wilayah / Instansi (Dinamis) --}}
                            <div>
                                <div class="text-[10px] text-slate-500 uppercase font-semibold" x-text="
                                    detailUser.role === 'WARGA' ? '{{ label_kelurahan() }}' :
                                    detailUser.role === 'OP_KELURAHAN' ? '{{ label_kelurahan() }}' :
                                    detailUser.role === 'OP_KECAMATAN' ? '{{ label_wilayah() }}' :
                                    detailUser.role === 'OP_SKPD' ? 'Instansi (SKPD)' :
                                    detailUser.role === 'BAPPEDA' ? (detailUser.is_koordinator ? 'Wilayah Diampu (Koordinator)' : 'Wilayah Diampu (Staf)') :
                                    detailUser.role === 'EKSEKUTIF' || detailUser.role === 'DPR' ? 'Akses Wilayah' :
                                    'Akses Global'
                                "></div>
                                <div class="text-sm font-medium text-slate-800 dark:text-slate-200 mt-1" x-text="detailWilayah"></div>
                            </div>
                        </div>
                        
                        <button type="button" @click="detailModalOpen = false" class="w-full mt-6 bg-slate-900 hover:bg-black dark:bg-white/10 dark:hover:bg-white/20 text-white py-2.5 rounded-lg font-semibold transition">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        // FUNGSI GLOBAL: Inisialisasi semua Tom Select
        window.initSearchableSelects = function() {
            setTimeout(function() {
                document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                    if (el.tomselect) return;
                    new TomSelect(el, {
                        placeholder: el.dataset.placeholder || 'Pilih...',
                        allowEmptyOption: el.dataset.allowEmpty === 'true',
                        maxOptions: null,
                        searchField: ['text', 'optgroup'],
                        sortField: [{ field: 'optgroup', direction: 'asc' }, { field: '$order' }],
                        onChange: function(value) { el.dispatchEvent(new Event('change', { bubbles: true })); },
                        render: {
                            option: function (data, escape) { return '<div class="py-0.5">' + escape(data.text) + '</div>'; },
                            no_results: function (data, escape) { return '<div class="no-results px-3 py-2 text-sm text-slate-500">Tidak ditemukan</div>'; }
                        }
                    });
                });
            }, 150);
        };

        // FUNGSI GLOBAL: Destroy semua Tom Select
        window.destroySearchableSelects = function() {
            document.querySelectorAll('select[data-searchable-select]').forEach(function(el) {
                if (el.tomselect) { el.tomselect.destroy(); }
            });
        };

        // ✅ FUNGSI BARU: Cascading Kampung
        window.updateKampungOptions = function(kelurahanId, kampungSelectId, selectedKampungId = null) {
            const el = document.getElementById(kampungSelectId);
            if (!el) return;
            
            // Inisialisasi TomSelect untuk Kampung jika belum ada
            if (!el.tomselect) {
                new TomSelect(el, { 
                    placeholder: 'Pilih Kampung (opsional)...', 
                    allowEmptyOption: true, 
                    maxOptions: null 
                });
            }
            
            const tsKampung = el.tomselect;
            tsKampung.clear(true);
            tsKampung.clearOptions();
            tsKampung.addOption({ value: '', text: '' });

            const list = (window.kampungData && window.kampungData[kelurahanId]) || [];
            if (!kelurahanId || list.length === 0) {
                tsKampung.disable();
                tsKampung.refreshOptions(false);
                return;
            }

            tsKampung.enable();
            list.forEach(function (k) {
                tsKampung.addOption({ value: String(k.id), text: k.nama });
            });
            
            if (selectedKampungId) {
                tsKampung.setValue(String(selectedKampungId), true);
            }
            tsKampung.refreshOptions(false);
        };

        function userManagement() {
            return {
                modalOpen: false,
                role: '',
                isKoordinator: false,
                editModalOpen: false,
                editUser: {},
                detailModalOpen: false,
                detailUser: {},
                detailWilayah: '',
                search: '',
                filterRole: '',
                isLoading: false,

                openCreateModal() {
                    window.destroySearchableSelects();
                    this.role = '';
                    this.isKoordinator = false;
                    this.modalOpen = true;
                    this.$nextTick(() => { 
                        window.initSearchableSelects(); 
                    });
                },

                openEditModal(event) {
                    const btn = event.target.closest('button');
                    const userData = JSON.parse(btn.dataset.user);

                    window.destroySearchableSelects();
                    this.editUser = { 
                        ...userData, 
                        is_koordinator: Boolean(userData.is_koordinator),
                        assigned_wilayah: userData.assigned_wilayah || []
                    };
                    this.editModalOpen = true;
                    this.$nextTick(() => { 
                        window.initSearchableSelects(); 
                    });
                },
                
                openDetailModal(event) {
                    const btn = event.target.closest('button');
                    const userData = JSON.parse(btn.dataset.user);
                    const namaWilayah = btn.dataset.namaWilayah;

                    this.detailUser = userData;
                    this.detailWilayah = namaWilayah;
                    this.detailModalOpen = true;
                },

                init() {
                    // ✅ WATCHER ROLE: Memantau saat Role berubah di modal TAMBAH
                    this.$watch('role', (newRole) => {
                        if (this.modalOpen) {
                            this.$nextTick(() => {
                                window.initSearchableSelects();
                                if (newRole === 'WARGA') {
                                    // Beri waktu TomSelect untuk render (150ms dari initSearchableSelects + buffer)
                                    setTimeout(() => {
                                        const elKel = document.getElementById('create_kelurahan');
                                        if (elKel && elKel.tomselect) {
                                            elKel.tomselect.off('change'); // Bersihkan listener lama
                                            elKel.tomselect.on('change', (val) => {
                                                window.updateKampungOptions(val, 'create_kampung');
                                            });
                                            // Jika Kelurahan sudah ada nilainya (misal auto-fill), panggil fungsinya
                                            if (elKel.value) {
                                                window.updateKampungOptions(elKel.value, 'create_kampung');
                                            }
                                        }
                                    }, 250);
                                }
                            });
                        }
                    });

                    // ✅ WATCHER ROLE: Memantau saat Role berubah di modal EDIT
                    this.$watch('editUser.role', (newRole) => {
                        if (this.editModalOpen) {
                            this.$nextTick(() => {
                                window.initSearchableSelects();
                                if (newRole === 'WARGA') {
                                    setTimeout(() => {
                                        const elKel = document.getElementById('edit_kelurahan');
                                        if (elKel && elKel.tomselect) {
                                            elKel.tomselect.off('change');
                                            elKel.tomselect.on('change', (val) => {
                                                window.updateKampungOptions(val, 'edit_kampung');
                                            });
                                            // Tembak data awal (isi Kelurahan & Kampung yang tersimpan)
                                            if (elKel.value) {
                                                window.updateKampungOptions(elKel.value, 'edit_kampung', this.editUser.id_kampung);
                                            }
                                        }
                                    }, 250);
                                }
                            });
                        }
                    });
                },

                resetFilters() {
                    this.search = '';
                    this.filterRole = '';
                    document.querySelectorAll('select[data-searchable-select]').forEach(el => {
                        if (el.tomselect) { el.tomselect.clear(); }
                    });
                    this.fetchData();
                },

                fetchData() {
                    this.isLoading = true;
                    let params = new URLSearchParams();
                    if (this.search) params.append('q', this.search);
                    if (this.filterRole) params.append('role', this.filterRole);

                    fetch(`{{ url()->current() }}?` + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.text())
                    .then(html => {
                        document.getElementById('table-container').innerHTML = html;
                        this.isLoading = false;
                        if(window.lucide) lucide.createIcons();
                        if (window.Alpine) { window.Alpine.initTree(document.getElementById('table-container')); }
                    })
                    .catch(() => { this.isLoading = false; });
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            window.initSearchableSelects();
        });
    </script>
    @endpush
</x-layouts.operator>