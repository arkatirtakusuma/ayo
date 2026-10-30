@php
    $authRole = auth()->user()->role;
    $prefix = match($authRole) {
        \App\Enums\Role::OP_KECAMATAN => 'operator.kecamatan.user',
        \App\Enums\Role::OP_KELURAHAN => 'operator.kelurahan.user',
        default => 'operator.bappeda.user',
    };
@endphp

<x-layouts.operator title="Manajemen User — AYO" active-menu="role">
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen User & Role</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola akun operator dan warga sesuai dengan kewenangan wilayah Anda.</p>
        </div>
        <button type="button" onclick="document.getElementById('modalTambah').showModal()" class="inline-flex items-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 text-sm font-semibold transition">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah User
        </button>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif

    @if (session('error'))
        <x-alert type="error" class="mb-4" title="Gagal">{{ session('error') }}</x-alert>
    @endif

    <div x-data="userFilter()" class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-white/5 flex items-center justify-between">
            <div class="w-full md:w-64">
                <select x-model="search" x-on:change="fetchData" data-searchable-select data-allow-empty="false" data-placeholder="Cari nama / NIK..." class="w-full">
                    <option value=""></option>
                    @foreach($users as $u)
                        <option value="{{ $u->name }}">{{ $u->name }} ({{ $u->nik ?? 'No NIK' }})</option>
                    @endforeach
                </select>
            </div>
            <div x-show="isLoading" class="text-xs text-primary-500 animate-pulse">Memuat...</div>
        </div>

        <div id="table-container">
            @include('operator.user._table', ['users' => $users, 'prefix' => $prefix])
        </div>
    </div>

    {{-- Modal Tambah User --}}
    <dialog id="modalTambah" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 w-[95%] max-w-lg bg-transparent backdrop:bg-black/50">
        <div class="bg-white dark:bg-[#16171C] rounded-2xl p-6 border border-slate-200 dark:border-white/10 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-4">Tambah User Baru</h3>
            <form method="POST" action="{{ route($prefix . '.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Email</label>
                    <input type="email" name="email" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">NIK (Opsional)</label>
                    <input type="text" name="nik" maxlength="16" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Password</label>
                    <input type="password" name="password" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Role</label>
                        <select name="role" required class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                            @foreach($availableRoles as $r)
                                <option value="{{ $r->value }}">{{ $r->value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Wilayah (Kelurahan)</label>
                        <select name="id_wilayah" class="w-full rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-sm px-3 py-2">
                            <option value="">— Pilih —</option>
                            @foreach($availableWilayah as $w)
                                <option value="{{ $w->id }}">{{ $w->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end pt-4 gap-2">
                    <button type="button" onclick="document.getElementById('modalTambah').close()" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-6 py-2 text-sm text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
                </div>
            </form>
        </div>
    </dialog>

    @push('scripts')
    <script>
        function userFilter() {
            return {
                search: '',
                isLoading: false,
                fetchData() {
                    this.isLoading = true;
                    fetch(`{{ url()->current() }}?q=${this.search}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.text())
                    .then(html => {
                        document.getElementById('table-container').innerHTML = html;
                        this.isLoading = false;
                    });
                }
            }
        }
    </script>
    @endpush
</x-layouts.operator>