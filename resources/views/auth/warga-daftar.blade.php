<x-layouts.auth>
    {{-- Load Tom Select via CDN --}}
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    
    <div class="w-full max-w-lg mx-auto">
        {{-- Header --}}
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-white mb-2">Pendaftaran Akun Warga</h1>
            <p class="text-sm text-slate-400">Lengkapi data diri sesuai KTP untuk validasi wilayah.</p>
        </div>

        {{-- Form Card --}}
        <div class="bg-white/5 border border-white/10 rounded-2xl p-6 backdrop-blur-xl shadow-2xl">
            @if ($errors->any())
                <div class="mb-4 p-3 bg-red-500/10 border border-red-500/20 rounded-lg text-sm text-red-400">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('warga.daftar.submit') }}" class="space-y-4">
                @csrf

                {{-- 1. NIK --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">NIK (16 Digit) <span class="text-red-400">*</span></label>
                    <input type="text" name="nik" value="{{ old('nik') }}" required maxlength="16" pattern="\d{16}" placeholder="3471xxxxxxxxxxxx" class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>

                {{-- 2. Nama Lengkap --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap <span class="text-red-400">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500">
                </div>

                {{-- 3. Alamat --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Alamat Rumah (Jalan/Gang) <span class="text-red-400">*</span></label>
                    <input type="text" name="alamat" value="{{ old('alamat') }}" required placeholder="Contoh: Jl. Magelang No. 10" class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500">
                </div>

                {{-- 4. RT & RW --}}
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">RT <span class="text-red-400">*</span></label>
                        <input type="text" name="rt" value="{{ old('rt') }}" required placeholder="001" class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">RW <span class="text-red-400">*</span></label>
                        <input type="text" name="rw" value="{{ old('rw') }}" required placeholder="005" class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500">
                    </div>
                </div>

                {{-- 5. Nomor HP --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Nomor HP (WhatsApp) <span class="text-red-400">*</span></label>
                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" required placeholder="0812xxxxxxxx" class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500">
                </div>

                {{-- 5.5. Email (BARU) --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Alamat Email <span class="text-red-400">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com" class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500">
                </div>

                {{-- 6. Password --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Password <span class="text-red-400">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500">
                </div>

                {{-- 7. Kelurahan + Kampung (Cascading) --}}
                @php
                    $currentTenantId = app()->bound('tenant') ? app('tenant')->id : null;
                    $kecamatans = $currentTenantId
                        ? \App\Models\Wilayah::where('tenant_id', $currentTenantId)
                            ->where('level', 'KECAMATAN')
                            ->where('aktif', true)
                            ->with(['anak' => function ($q) {
                                $q->where('level', 'KELURAHAN')->where('aktif', true)->orderBy('nama');
                            }])
                            ->orderBy('nama')
                            ->get()
                        : collect();

                    $kampungs = $currentTenantId
                        ? \App\Models\Wilayah::where('tenant_id', $currentTenantId)
                            ->where('level', 'KAMPUNG')
                            ->where('aktif', true)
                            ->orderBy('nama')
                            ->get()
                            ->groupBy('id_induk')
                        : collect();
                @endphp

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">{{ label_kelurahan() }} <span class="text-red-400">*</span></label>
                    <div class="w-full">
                        <select name="id_wilayah" id="kelurahan" required 
                                data-searchable-select 
                                data-allow-empty="false" 
                                data-placeholder="Ketik nama {{ label_kelurahan_lower() }} / {{ label_wilayah_lower() }}..."
                                class="w-full">
                            <option value=""></option>
                            @foreach($kecamatans as $kec)
                                <optgroup label="{{ $kec->nama }}">
                                    @foreach($kec->anak as $kel)
                                        <option value="{{ $kel->id }}" {{ old('id_wilayah') == $kel->id ? 'selected' : '' }}>
                                            {{ $kel->nama }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- 7.5. Kampung (Opsional, muncul setelah Kelurahan dipilih) --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">{{ label_kampung() }} <span class="text-slate-500 font-normal">(opsional)</span></label>
                    <select name="id_kampung" id="kampung" data-initial-kampung="{{ old('id_kampung') }}" class="w-full">
                        <option value=""></option>
                    </select>
                    <p class="text-[11px] text-slate-500 mt-1">Pilih {{ label_kelurahan_lower() }} dulu untuk menampilkan daftar {{ label_kampung_lower() }}.</p>
                </div>

                {{-- Embed data kampung untuk JS --}}
                <script>
                    window.kampungData = {!! json_encode($kampungs->map(fn($g) => $g->map(fn($k) => ['id' => $k->id, 'nama' => $k->nama])->values())->toArray()) !!};
                </script>

                {{-- Submit --}}
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-lg px-4 py-3 mt-4 transition shadow-lg shadow-primary-600/30">
                    Daftar & Kirim OTP
                </button>

                <p class="text-center text-xs text-slate-400 mt-4">
                    Sudah punya akun? <a href="{{ route('warga.masuk') }}" class="text-primary-400 hover:underline">Masuk di sini</a>
                </p>
            </form>
        </div>
    </div>

    {{-- STYLE TOM SELECT (Dark Mode) --}}
    <style>
        .ts-wrapper.single .ts-control {
            background-color: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
            border-radius: 0.5rem !important;
            padding: 0.55rem 1rem !important;
            min-height: 44px;
            box-shadow: none !important;
        }
        .ts-wrapper.focus .ts-control {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 1px #3b82f6 !important;
        }
        .ts-wrapper.single .ts-control > input { color: #ffffff !important; }
        .ts-wrapper.single .ts-control .item { color: #ffffff !important; }
        .ts-wrapper .ts-control::after { border-color: #cbd5e1 transparent transparent !important; }
        .ts-dropdown {
            background-color: #1e293b !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 0.5rem !important;
            margin-top: 4px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.8) !important;
            z-index: 9999 !important;
        }
        .ts-dropdown .option {
            color: #cbd5e1 !important;
            background-color: transparent !important;
            padding: 8px 12px !important;
            border-radius: 0.25rem;
            margin: 0 4px;
        }
        .ts-dropdown .option:hover, .ts-dropdown .option.active {
            background-color: rgba(59, 130, 246, 0.2) !important;
            color: #ffffff !important;
        }
        .ts-dropdown .optgroup-header {
            background-color: #0f172a !important;
            color: #94a3b8 !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            padding: 10px 12px 6px !important;
            border-top: 1px solid rgba(255, 255, 255, 0.05) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
            margin-top: 4px;
        }
        .ts-dropdown .optgroup:first-child .optgroup-header {
            border-top: none !important;
            margin-top: 0;
        }
        .ts-dropdown .no-results {
            color: #94a3b8 !important;
            background-color: transparent !important;
            padding: 12px !important;
        }
    </style>

    {{-- SCRIPT TOM SELECT --}}
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof TomSelect === 'undefined') return;

            // ==== 1. Init Kelurahan ====
            document.querySelectorAll('select[data-searchable-select]').forEach(function (el) {
                if (el.tomselect) return;

                new TomSelect(el, {
                    placeholder: el.dataset.placeholder || 'Ketik untuk mencari...',
                    allowEmptyOption: el.dataset.allowEmpty === 'true',
                    maxOptions: null,
                    searchField: ['text', 'optgroup'],
                    sortField: [
                        { field: 'optgroup', direction: 'asc' },
                        { field: '$order' }
                    ],
                    score: function(search) {
                        var score = this.getScoreFunction(search);
                        return function(item) {
                            if (!search || search.trim().length === 0) {
                                return 0;
                            }
                            return score(item);
                        };
                    },
                    render: {
                        option: function (data, escape) {
                            return '<div class="py-0.5">' + escape(data.text) + '</div>';
                        },
                        no_results: function (data, escape) {
                            return '<div class="no-results text-sm">Ketik nama {{ label_kelurahan_lower() }} / {{ label_wilayah_lower() }}...</div>';
                        }
                    }
                });
            });

            // ==== 2. Init Kampung (Cascading) ====
            const elKel = document.getElementById('kelurahan');
            const elKampung = document.getElementById('kampung');
            if (!elKel || !elKampung) return;

            const tsKampung = new TomSelect(elKampung, {
                placeholder: 'Pilih {{ label_kampung_lower() }} (opsional)...',
                allowEmptyOption: true,
                maxOptions: null,
            });

            const fillKampung = function (kelId, selectedId) {
                tsKampung.clear(true);
                tsKampung.clearOptions();
                tsKampung.addOption({ value: '', text: '' });

                const list = (window.kampungData && window.kampungData[kelId]) || [];
                if (!kelId || list.length === 0) {
                    tsKampung.disable();
                    tsKampung.refreshOptions(false);
                    return;
                }

                tsKampung.enable();
                list.forEach(function (k) {
                    tsKampung.addOption({ value: String(k.id), text: k.nama });
                });
                if (selectedId) {
                    tsKampung.setValue(String(selectedId), true);
                }
                tsKampung.refreshOptions(false);
            };

            elKel.addEventListener('change', function () {
                fillKampung(this.value, null);
            });

            const initialKampung = elKampung.dataset.initialKampung || '';
            if (elKel.value) {
                fillKampung(elKel.value, initialKampung);
            } else {
                tsKampung.disable();
            }
        });
    </script>
</x-layouts.auth>