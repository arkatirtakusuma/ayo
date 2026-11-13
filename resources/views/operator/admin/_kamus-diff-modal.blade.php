{{-- Partial: modal warning diff untuk form Edit --}}
<div id="diff-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-white dark:bg-[#16171C] rounded-2xl shadow-2xl w-full max-w-2xl border border-slate-200 dark:border-white/10 max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-white/10 flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Perubahan Material Terdeteksi</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Status item masih <strong>TETAP</strong>, tapi ada field yang berbeda dari tahun sebelumnya.
                    </p>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div id="diff-list" class="space-y-2"></div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 dark:border-white/10 flex flex-wrap justify-end gap-2 bg-slate-50 dark:bg-white/[0.02]">
            <button type="button" onclick="closeDiffModal()"
                    class="px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-white/5 border border-slate-300 dark:border-white/10 rounded-lg hover:bg-slate-100 dark:hover:bg-white/10 transition">
                Batal
            </button>
            <button type="button" onclick="submitWithFlag('tetap')"
                    class="px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-300 bg-slate-200 dark:bg-white/10 hover:bg-slate-300 dark:hover:bg-white/20 rounded-lg transition">
                Tetap TETAP & Simpan
            </button>
            <button type="button" onclick="submitWithFlag('berubah')"
                    class="px-4 py-2 text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-lg transition">
                Ubah ke BERUBAH & Simpan
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function showDiffModal(diffData) {
        const modal = document.getElementById('diff-modal');
        const list = document.getElementById('diff-list');

        const fieldLabels = {
            'nama_item': 'Nama Item',
            'keywords': 'Keywords (Kata Kunci)',
            'definisi_operasional': 'Definisi Operasional',
            'syarat_ketentuan': 'Syarat & Ketentuan',
            'harga_satuan_min': 'Harga Min',
            'harga_satuan_max': 'Harga Max',
            'satuan': 'Satuan',
        };

        list.innerHTML = '';
        Object.entries(diffData.diffs).forEach(([field, d]) => {
            const row = document.createElement('div');
            row.className = 'p-3 rounded-lg border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10';
            const label = fieldLabels[field] || field;
            const oldVal = d.old === null ? '(kosong)' : String(d.old).substring(0, 200);
            const newVal = d.new === null ? '(kosong)' : String(d.new).substring(0, 200);
            row.innerHTML = `
                <div class="text-xs font-semibold text-amber-900 dark:text-amber-200 mb-1">${label}</div>
                <div class="text-[11px] text-red-700 dark:text-red-400 mb-0.5"><strong>Lama (${diffData.parent_year}):</strong> ${oldVal}</div>
                <div class="text-[11px] text-emerald-700 dark:text-emerald-400"><strong>Baru:</strong> ${newVal}</div>
            `;
            list.appendChild(row);
        });

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        window.lucide && lucide.createIcons();
    }

    function closeDiffModal() {
        const modal = document.getElementById('diff-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function submitWithFlag(flag) {
    console.log('[diff-modal] submitWithFlag:', flag);

    const input = document.getElementById('_diff_confirmed');
    if (!input) {
        alert('Error: _diff_confirmed tidak ditemukan');
        return;
    }
    input.value = flag;

    const form = input.closest('form');
    if (!form) {
        alert('Error: form tidak ditemukan');
        return;
    }

    // Sync DOM-based via window function
    if (typeof window.__kamusEditSync === 'function') {
        console.log('[diff-modal] Calling __kamusEditSync');
        window.__kamusEditSync();
    } else {
        console.warn('[diff-modal] __kamusEditSync tidak ada — sync manual');
        // Fallback langsung baca DOM
        const qlDef = document.querySelector('#editor_definisi_edit .ql-editor');
        const inputDef = document.getElementById('input_definisi_edit');
        if (qlDef && inputDef) inputDef.value = qlDef.innerHTML;
    }

    // Verifikasi
    const hidden = document.getElementById('input_definisi_edit');
    console.log('[diff-modal] Hidden length setelah sync:', hidden?.value?.length);

    // Submit
    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    } else {
        form.submit();
    }
}

    @if (session('_diff_warning'))
        document.addEventListener('DOMContentLoaded', function () {
            showDiffModal(@json(session('_diff_warning')));
        });
    @endif
</script>
@endpush