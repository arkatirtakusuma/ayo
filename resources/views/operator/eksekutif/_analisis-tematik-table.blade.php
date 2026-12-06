<div class="w-full">
    <table class="w-full text-sm text-left border-collapse border border-slate-300 dark:border-slate-700">
        <thead class="bg-slate-100 dark:bg-white/10">
            <tr>
                <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Judul Tema</th>
                <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif">Dibuat Oleh</th>
                <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif text-center">Waktu</th>
                <th class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-serif text-center w-32">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($riwayats as $r)
            <tr class="hover:bg-slate-50 dark:hover:bg-white/5">
                <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 font-bold">{{ $r->judul_tema }}</td>
                <td class="px-4 py-2 border border-slate-300 dark:border-slate-700">{{ $r->user->name ?? 'User' }}</td>
                <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-center text-xs">
                    {{ $r->created_at->locale('id')->isoFormat('dddd, D MMM YYYY HH:mm') }}
                </td>
                <td class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-center">
                    <div class="flex justify-center gap-2">
                        <a href="{{ route('eksekutif.analisis-tematik.view', $r->id) }}" class="p-1.5 rounded-lg bg-primary-50 text-primary-600 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400 transition" title="Lihat Analisis">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </a>
                        @if(auth()->id() === $r->id_user)
                            <form method="POST" action="{{ route('eksekutif.analisis-tematik.hapus', $r->id) }}" onsubmit="return confirm('Hapus riwayat ini?')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition" title="Hapus Riwayat">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-6 border border-slate-300 dark:border-slate-700 text-center text-slate-500 italic">
                    Belum ada riwayat analisis.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <div class="mt-4">
        {{ $riwayats->links() }}
    </div>
</div>