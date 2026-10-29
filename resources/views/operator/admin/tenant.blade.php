<x-layouts.operator title="Manajemen Tenant — AYO" active-menu="tenant">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Manajemen Tenant (Pemda)</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola daftar Pemerintah Daerah yang menyewa aplikasi AYO.</p>
    </div>

    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/5 rounded-xl overflow-hidden">
        <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
            <thead class="bg-slate-50 dark:bg-white/[0.02] text-xs uppercase font-semibold text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Nama Pemda</th>
                    <th class="px-4 py-3">Domain</th>
                    <th class="px-4 py-3">Terminologi Wilayah</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse($tenants as $t)
                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 font-mono text-xs">{{ $t->kode_tenant }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $t->nama_pemda }}</td>
                        <td class="px-4 py-3">{{ $t->domain }}</td>
                        <td class="px-4 py-3 text-xs">
                            {{ $t->label_wilayah_induk ?? 'Kota' }} / {{ $t->label_wilayah ?? 'Kecamatan' }} / {{ $t->label_kelurahan ?? 'Kelurahan' }}
                        </td>
                        <td class="px-4 py-3">
                            @if($t->aktif)
                                <span class="text-xs font-semibold text-emerald-600">Aktif</span>
                            @else
                                <span class="text-xs font-semibold text-red-500">Non-Aktif</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada tenant terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
        
        @if($tenants->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-white/5">
                {{ $tenants->links() }}
            </div>
        @endif
    </div>
</x-layouts.operator>