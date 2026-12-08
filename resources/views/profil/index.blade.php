@php
    $isOperator = auth()->user()->role->isOperator();
    $layout = $isOperator ? 'layouts.operator' : 'layouts.publik';
    $activeMenu = $isOperator ? 'profil' : '';
@endphp

<x-dynamic-component :component="$layout" title="Profil Saya — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" :active-menu="$activeMenu">
    
    {{-- LOAD TOM SELECT STYLES & CUSTOM CSS --}}
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
        <style>
            /* Styling Tom Select agar selaras dengan desain profil (Light/Dark mode) */
            .ts-wrapper.single .ts-control {
                background-color: #f8fafc !important; /* bg-slate-50 */
                border: 1px solid #cbd5e1 !important; /* border-slate-300 */
                color: #0f172a !important;
                border-radius: 0.75rem !important; /* rounded-xl */
                padding: 0.75rem 1rem !important;
                min-height: 46px;
                font-size: 0.875rem !important;
                box-shadow: none !important;
            }
            
            /* Dark mode override */
            html.dark .ts-wrapper.single .ts-control {
                background-color: #0F1014 !important; /* dark:bg-[#0F1014] */
                border-color: rgba(255, 255, 255, 0.1) !important;
                color: #ffffff !important;
            }

            .ts-wrapper.focus .ts-control {
                border-color: #3b82f6 !important;
                box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
            }

            /* Dropdown Container */
            .ts-dropdown {
                background-color: #ffffff !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 0.75rem !important;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1) !important;
                z-index: 9999 !important;
                margin-top: 4px !important;
            }
            
            html.dark .ts-dropdown {
                background-color: #16171C !important;
                border-color: rgba(255, 255, 255, 0.1) !important;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5) !important;
            }

            /* Options */
            .ts-dropdown .option {
                color: #334155 !important;
                padding: 8px 12px !important;
            }
            html.dark .ts-dropdown .option {
                color: #cbd5e1 !important;
            }

            /* Hover State */
            .ts-dropdown .option:hover, 
            .ts-dropdown .option.active {
                background-color: #eff6ff !important; /* light blue */
                color: #1d4ed8 !important;
            }
            html.dark .ts-dropdown .option:hover, 
            html.dark .ts-dropdown .option.active {
                background-color: rgba(59, 130, 246, 0.2) !important;
                color: #ffffff !important;
            }

            /* Optgroup Header (Kecamatan) */
            .ts-dropdown .optgroup-header {
                background-color: #f8fafc !important;
                color: #64748b !important;
                font-size: 10px !important;
                font-weight: 800 !important;
                text-transform: uppercase !important;
                letter-spacing: 0.05em !important;
                padding: 10px 12px 6px !important;
                border-top: 1px solid #f1f5f9 !important;
                border-bottom: 1px solid #f1f5f9 !important;
            }
            html.dark .ts-dropdown .optgroup-header {
                background-color: #0f172a !important;
                color: #94a3b8 !important;
                border-top-color: rgba(255, 255, 255, 0.05) !important;
                border-bottom-color: rgba(255, 255, 255, 0.05) !important;
            }
        </style>
    @endpush

    {{-- HERO SECTION (Hanya muncul untuk layout publik/warga) --}}
    @if(!$isOperator)
        <section class="relative overflow-hidden bg-[#0A0F1E] text-white pt-32 pb-24">
            <div class="absolute inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] opacity-80"></div>
            <div class="absolute -top-40 -right-32 w-[500px] h-[500px] bg-blue-500/30 rounded-full blur-[120px]"></div>
            <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px); background-size: 40px 40px;"></div>

            <div class="relative max-w-7xl mx-auto px-6 text-center">
                <h1 class="text-4xl md:text-5xl font-black tracking-tighter leading-[1.1] mb-4">Profil Saya</h1>
                <p class="text-base text-slate-400 font-medium">Kelola informasi akun dan keamanan Anda.</p>
            </div>
        </section>
    @endif

    {{-- KONTEN UTAMA --}}
    <main class="{{ !$isOperator ? 'relative -mt-10 z-10 pb-24' : 'py-8' }}">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            
            {{-- Header untuk Operator (karena Warga sudah pakai Hero) --}}
            @if($isOperator)
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Profil Saya</h1>
                    <p class="text-sm text-slate-500">Kelola informasi akun dan keamanan Anda.</p>
                </div>
            @endif

            {{-- Flash Messages --}}
            @if (session('sukses'))
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-5 h-5"></i> {{ session('sukses') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-bold flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i> {{ session('error') }}
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <!-- Sidebar Info -->
                <div class="md:col-span-1">
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-6 text-center shadow-xl">
                        <div class="w-24 h-24 mx-auto bg-gradient-to-br from-primary-500 to-indigo-600 rounded-full flex items-center justify-center text-white text-3xl font-extrabold shadow-lg mb-4 border-4 border-white dark:border-[#16171C]">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                        <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ auth()->user()->name }}</h2>
                        <p class="text-xs text-slate-500 mt-1">{{ auth()->user()->email ?? auth()->user()->nik }}</p>
                        
                        <div class="mt-6 pt-6 border-t border-slate-100 dark:border-white/5">
                            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Wilayah Anda</div>
                            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-white/5 rounded-lg text-sm font-bold text-slate-700 dark:text-slate-300">
                                <i data-lucide="map-pin" class="w-4 h-4 text-primary-500"></i>
                                {{ label_kelurahan() }} {{ auth()->user()->wilayah->nama ?? '-' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Edit -->
                <div class="md:col-span-2 space-y-6">
                    
                    <!-- Form Profil -->
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-6 md:p-8 shadow-xl">
                        <h3 class="text-lg font-black text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                            <i data-lucide="user" class="w-5 h-5 text-primary-500"></i> Informasi Pribadi
                        </h3>
                        
                        <form action="{{ route('profil.update') }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')

                            {{-- NIK (Read-only) --}}
                            @if(auth()->user()->role === \App\Enums\Role::WARGA && auth()->user()->nik)
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">NIK (Nomor Induk Kependudukan)</label>
                                <div class="flex items-center gap-2">
                                    <input type="text" value="{{ auth()->user()->nik }}" disabled
                                           class="w-full rounded-xl border border-slate-200 dark:border-white/5 bg-slate-100 dark:bg-white/5 text-sm px-4 py-3 text-slate-500 dark:text-slate-400 cursor-not-allowed font-mono">
                                    <div title="NIK tidak dapat diubah sendiri. Hubungi Operator {{ label_kelurahan() }} untuk perbaikan." 
                                         class="flex-shrink-0 w-8 h-8 rounded-full bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-400 cursor-help">
                                        <i data-lucide="lock" class="w-4 h-4"></i>
                                    </div>
                                </div>
                                <p class="text-[10px] text-slate-400 mt-1.5 italic">NIK hanya bisa diubah oleh Operator {{ label_kelurahan() }}.</p>
                            </div>
                            @endif
                            
                            {{-- Nama Lengkap --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Nama Lengkap</label>
                                <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>
    
                            {{-- Email --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Alamat Email</label>
                                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" placeholder="nama@email.com"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>
                            
                            {{-- Nomor HP --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Nomor HP</label>
                                <input type="text" name="no_hp" value="{{ old('no_hp', auth()->user()->no_hp) }}" required
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>
    
                            {{-- Alamat --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Alamat Rumah</label>
                                <input type="text" name="alamat" value="{{ old('alamat', auth()->user()->alamat) }}" required placeholder="Contoh: Jl. Magelang No. 10"
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>
    
                            {{-- RT & RW --}}
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">RT</label>
                                    <input type="text" name="rt" value="{{ old('rt', auth()->user()->rt) }}" required placeholder="001"
                                           class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">RW</label>
                                    <input type="text" name="rw" value="{{ old('rw', auth()->user()->rw) }}" required placeholder="005"
                                           class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                                </div>
                            </div>
    
                            {{-- Wilayah (Kelurahan) + Kampung --}}
                            @if(auth()->user()->role === \App\Enums\Role::WARGA)
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">{{ label_kelurahan() }}</label>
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
                                    @endphp
                                    <select name="id_wilayah" id="edit_wilayah" required 
                                            data-searchable-select 
                                            data-allow-empty="false" 
                                            data-placeholder="Cari {{ label_kelurahan_lower() }}..."
                                            class="w-full">
                                        <option value=""></option>
                                        @foreach($kecamatans as $kec)
                                            <optgroup label="{{ $kec->nama }}">
                                                @foreach($kec->anak as $kel)
                                                    <option value="{{ $kel->id }}" {{ old('id_wilayah', auth()->user()->id_wilayah) == $kel->id ? 'selected' : '' }}>
                                                        {{ $kel->nama }}
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">{{ label_kampung() }} <span class="font-normal text-slate-400">(opsional)</span></label>
                                    <select name="id_kampung" id="edit_kampung" data-initial-kampung="{{ old('id_kampung', auth()->user()->id_kampung) }}" class="w-full">
                                        <option value=""></option>
                                    </select>
                                </div>

                                <script>
                                    window.kampungData = {!! json_encode(($kampungs ?? collect())->map(fn($g) => $g->map(fn($k) => ['id' => $k->id, 'nama' => $k->nama])->values())->toArray()) !!};
                                </script>
                            @endif
    
                            <div class="pt-4 text-right">
                                <button type="submit" class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white px-6 py-2.5 rounded-xl font-bold text-sm shadow-md transition">
                                    <i data-lucide="save" class="w-4 h-4"></i> Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Form Password -->
                    <div class="bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-3xl p-6 md:p-8 shadow-xl" id="password">
                        <h3 class="text-lg font-black text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                            <i data-lucide="lock" class="w-5 h-5 text-primary-500"></i> Ubah Password
                        </h3>
                        
                        <form action="{{ route('profil.password') }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')
                            
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Password Saat Ini</label>
                                <input type="password" name="current_password" required 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>
                            
                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Password Baru</label>
                                <input type="password" name="password" required 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1.5 uppercase tracking-wider">Konfirmasi Password Baru</label>
                                <input type="password" name="password_confirmation" required 
                                       class="w-full rounded-xl border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-4 py-3 text-slate-900 dark:text-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition">
                            </div>

                            <div class="pt-4 text-right">
                                <button type="submit" class="inline-flex items-center gap-2 bg-slate-900 hover:bg-black text-white px-6 py-2.5 rounded-xl font-bold text-sm shadow-md transition">
                                    <i data-lucide="key" class="w-4 h-4"></i> Ubah Password
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </main>

    {{-- LOAD TOM SELECT SCRIPT & INITIALIZATION --}}
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof TomSelect === 'undefined') return;

                // ==== 1. Kelurahan (existing) ====
                const elWilayah = document.getElementById('edit_wilayah');
                if (elWilayah && !elWilayah.tomselect) {
                    new TomSelect(elWilayah, {
                        placeholder: elWilayah.dataset.placeholder || 'Cari wilayah...',
                        allowEmptyOption: elWilayah.dataset.allowEmpty === 'true',
                        maxOptions: null,
                        searchField: ['text', 'optgroup'],
                        sortField: [
                            { field: 'optgroup', direction: 'asc' },
                            { field: '$order' }
                        ],
                        score: function (search) {
                            var score = this.getScoreFunction(search);
                            return function (item) {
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
                                return '<div class="no-results text-sm p-3 text-center text-slate-500">Ketik nama {{ label_kelurahan_lower() }} atau {{ label_wilayah_lower() }}...</div>';
                            }
                        }
                    });
                }

                // ==== 2. Kampung (baru — cascading) ====
                const elKampung = document.getElementById('edit_kampung');
                if (!elKampung || !elWilayah) return;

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

                elWilayah.addEventListener('change', function () {
                    fillKampung(this.value, null);
                });

                const initialKampung = elKampung.dataset.initialKampung || '';
                if (elWilayah.value) {
                    fillKampung(elWilayah.value, initialKampung);
                } else {
                    tsKampung.disable();
                }
            });
        </script>
    @endpush

</x-dynamic-component>