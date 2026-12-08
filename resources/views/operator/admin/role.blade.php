<x-layouts.operator title="Manajemen Role — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" active-menu="role">
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Role User</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola hak akses operator dan warga.</p>
        </div>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-4" title="Berhasil!">{{ session('sukses') }}</x-alert>
    @endif

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
                <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama / NIK</th>
                        <th class="px-4 py-3">Email / No HP</th>
                        <th class="px-4 py-3">Role Saat Ini</th>
                        <th class="px-4 py-3 text-right">Ubah Role</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @foreach($users as $u)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $u->name }}</div>
                                <div class="font-mono text-xs">{{ $u->nik ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div>{{ $u->email ?? '-' }}</div>
                                <div class="text-xs">{{ $u->no_hp ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-semibold px-2 py-1 bg-primary-100 text-primary-800 dark:bg-primary-500/20 dark:text-primary-300 rounded-full">
                                    {{ $u->role?->value ?? 'WARGA' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('operator.bappeda.user.update', $u->id) }}" class="flex justify-end gap-2 items-center">
                                    @csrf @method('PUT')
                                    <select name="role" class="rounded-lg border-slate-300 dark:border-white/10 bg-white dark:bg-white/5 text-xs px-2 py-1">
                                        @foreach(\App\Enums\Role::cases() as $role)
                                            <option value="{{ $role->value }}" {{ $u->role === $role ? 'selected' : '' }}>
                                                {{ $role->value }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2 py-1 text-[10px] font-semibold rounded bg-primary-600 hover:bg-primary-700 text-white transition">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-white/5">{{ $users->links() }}</div>
        @endif
    </div>
</x-layouts.operator>