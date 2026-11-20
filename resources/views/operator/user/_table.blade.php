<div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead class="bg-slate-50 dark:bg-white/[0.03] border-b border-slate-200 dark:border-white/10">
            <tr>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Nama / NIK</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Role</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Wilayah / Instansi</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Verifikasi</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($users as $user)
                @php
                    $authUser = auth()->user();
                    $canManage = false;
                    $prefix = $prefix ?? 'operator.bappeda.user';
                    
                    if ($authUser->id !== $user->id) {
                        if (in_array($authUser->role, [\App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN])) {
                            $canManage = true;
                        } elseif ($authUser->role === \App\Enums\Role::OP_KECAMATAN) {
                            $kelurahanIds = \App\Models\Wilayah::where('id_induk', $authUser->id_wilayah)->pluck('id')->toArray();
                            $canManage = in_array($user->id_wilayah, $kelurahanIds) && in_array($user->role, [\App\Enums\Role::WARGA, \App\Enums\Role::OP_KELURAHAN]);
                        } elseif ($authUser->role === \App\Enums\Role::OP_KELURAHAN) {
                            $canManage = $user->role === \App\Enums\Role::WARGA && $user->id_wilayah === $authUser->id_wilayah;
                        }
                    }

                    // Label wilayah/SKPD
                    $namaWilayah = '-';
                    if ($user->role === \App\Enums\Role::OP_SKPD && $user->skpd) {
                        $namaWilayah = $user->skpd->nama;
                    } elseif ($user->role === \App\Enums\Role::BAPPEDA) {
                        if ($user->is_koordinator) {
                            $namaWilayah = 'Semua Wilayah (Koordinator)';
                        } else {
                            $assigned = $user->kelurahanDiampu->pluck('nama')->toArray();
                            $namaWilayah = count($assigned) > 0 ? implode(', ', $assigned) : 'Belum ditugaskan';
                        }
                    } elseif ($user->wilayah) {
                        $namaWilayah = $user->wilayah->nama . ($user->wilayah->induk ? ', ' . $user->wilayah->induk->nama : '');
                        if ($user->kampung) {
                            $namaWilayah .= ' (' . $user->kampung->nama . ')'; // ✅ Tampilkan Kampung
                        }
                    } else {
                        $namaWilayah = 'Semua Wilayah';
                    }

                    // Amankan JSON
                    $userDetailJson = json_encode(array_merge(
                        $user->only('id', 'name', 'email', 'nik', 'role', 'id_wilayah', 'is_koordinator', 'aktif', 'alamat', 'rt', 'rw', 'no_hp', 'verifikasi_identitas'),
                        ['kampung_nama' => $user->kampung?->nama ?? '-'] // ✅ Tambah kampung_nama
                    ), JSON_HEX_APOS | JSON_HEX_QUOT);
                    
                    $userEditJson = json_encode(array_merge(
                        $user->only('id', 'name', 'email', 'nik', 'role', 'id_wilayah', 'id_skpd', 'is_koordinator', 'alamat', 'rt', 'rw', 'no_hp', 'verifikasi_identitas', 'id_kampung'), // ✅ Tambah id_kampung
                        ['assigned_wilayah' => $user->kelurahanDiampu->pluck('id')->map(fn($id) => (string) $id)->toArray()]
                    ), JSON_HEX_APOS | JSON_HEX_QUOT);
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition">
                    <td class="px-4 py-4">
                        <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $user->name }}</div>
                        <div class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $user->nik ?? $user->email ?? '—' }}</div>
                    </td>
                    <td class="px-4 py-4">
                        <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300">
                            {{ $user->role->value }}
                        </span>
                    </td>
                    <td class="px-4 py-4 text-xs text-slate-600 dark:text-slate-400">
                        {{ $namaWilayah }}
                    </td>
                    <td class="px-4 py-4">
                        @if($user->role === \App\Enums\Role::WARGA)
                            @php
                                $verif = $user->verifikasi_identitas ?? \App\Enums\MetodeVerifikasi::BELUM;
                            @endphp
                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold {{ $verif->sudahTerverifikasi() ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400' }}">
                                {{ $verif->label() }}
                            </span>
                        @else
                            <span class="text-[10px] text-slate-400 italic">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-4">
                        @if($user->aktif)
                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400">Aktif</span>
                        @else
                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400">Non-Aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-4 text-right space-x-1 whitespace-nowrap">
                        @if($canManage)
                            {{-- Detail (SVG Inline) --}}
                            <button type="button" 
                                    @click="openDetailModal($event)" 
                                    data-user="{{ $userDetailJson }}" 
                                    data-nama-wilayah="{{ $namaWilayah }}"
                                    class="p-1.5 text-blue-500 hover:text-blue-700 transition inline-flex items-center" 
                                    title="Lihat Detail">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>

                            {{-- Edit (SVG Inline) --}}
                            <button type="button" 
                                    @click="openEditModal($event)" 
                                    data-user="{{ $userEditJson }}" 
                                    class="p-1.5 text-primary-500 hover:text-primary-700 transition inline-flex items-center" 
                                    title="Edit">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                            </button>

                            {{-- Toggle Aktif --}}
                            <form action="{{ route($prefix . '.toggle', $user->id) }}" method="POST" class="inline-block">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-1 text-[11px] font-semibold rounded bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300 dark:hover:bg-white/20 transition" title="{{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                    {{ $user->aktif ? 'Non-aktifkan' : 'Aktifkan' }}
                                </button>
                            </form>

                            {{-- Hapus (SVG Inline) --}}
                            <form action="{{ route($prefix . '.destroy', $user->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus user {{ $user->name }}?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-1.5 text-red-500 hover:text-red-700 transition inline-flex items-center" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                </button>
                            </form>
                        @else
                            <span class="text-[10px] text-slate-400 italic">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada data user.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($users->hasPages())
    <div class="p-4 border-t border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
        {{ $users->links() }}
    </div>
@endif