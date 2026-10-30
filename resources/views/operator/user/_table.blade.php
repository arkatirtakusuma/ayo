<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
        <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
            <tr>
                <th class="px-4 py-3">Nama / NIK</th>
                <th class="px-4 py-3">Role</th>
                <th class="px-4 py-3">Wilayah</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($users as $u)
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-3">
                        <div class="font-medium text-slate-900 dark:text-white">{{ $u->name }}</div>
                        <div class="font-mono text-xs">{{ $u->nik ?? '-' }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-[10px] font-semibold px-2 py-1 bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300 rounded-full">
                            {{ $u->role?->value }}
                        </span>
                    </td>
                    <td class="px-4 py-3">{{ $u->wilayah?->nama ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <span class="text-xs font-semibold {{ $u->aktif ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $u->aktif ? 'Aktif' : 'Menunggu Verifikasi' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex justify-end gap-2 items-center">
                            @if($u->id !== auth()->id())
                                {{-- Tombol Toggle Status --}}
                                <form method="POST" action="{{ route($prefix . '.toggle', $u->id) }}" class="inline-block m-0 p-0">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="px-2 py-1 text-[10px] font-semibold rounded transition {{ $u->aktif ? 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' }}">
                                        {{ $u->aktif ? 'Non-aktifkan' : 'Validasi' }}
                                    </button>
                                </form>
                                
                                {{-- Tombol Hapus --}}
                                <form method="POST" action="{{ route($prefix . '.destroy', $u->id) }}" onsubmit="return confirm('Hapus user ini?');" class="inline-block">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 rounded transition" title="Hapus">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    </button>
                                </form>
                            @else
                                <span class="text-[10px] text-slate-400 italic px-2">Akun Anda</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Data user tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($users->hasPages())
    <div class="p-4 border-t border-slate-200 dark:border-white/5">{{ $users->appends(request()->query())->links() }}</div>
@endif