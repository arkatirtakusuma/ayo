<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftarkan Pemda Anda — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tom Select CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* =========================================
           TOM SELECT - DARK GLASSMORPHISM THEME
           ========================================= */
        .ts-wrapper.single .ts-control {
            background-color: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
            border-radius: 0.5rem !important;
            padding: 0.625rem 1rem !important;
            box-shadow: none !important;
            min-height: 42px;
            display: flex;
            align-items: center;
        }
        .ts-wrapper.single.input-active .ts-control {
            border-color: #3B82F6 !important;
            background-color: rgba(255, 255, 255, 0.08) !important;
        }
        .ts-wrapper.single .ts-control::after {
            border-color: #94a3b8 transparent transparent transparent !important;
        }
        .ts-wrapper.single .ts-control .item {
            color: #ffffff !important;
        }
        .ts-control input {
            color: #ffffff !important;
        }
        .ts-control input::placeholder {
            color: #94a3b8 !important;
            opacity: 1 !important;
        }
        .ts-dropdown {
            background-color: rgba(42, 64, 109, 0.95) !important;
            backdrop-filter: blur(10px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 0.5rem !important;
            margin-top: 4px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5) !important;
            color: #ffffff !important;
            z-index: 9999;
        }
        .ts-dropdown .option {
            padding: 0.5rem 1rem !important;
            color: #e2e8f0 !important;
            cursor: pointer !important;
        }
        .ts-dropdown .option:hover, 
        .ts-dropdown .option.active,
        .ts-dropdown .active {
            background-color: rgba(81, 112, 160, 0.35) !important;
            color: #ffffff !important;
        }
        .ts-dropdown .no-results {
            color: #94a3b8 !important;
            padding: 0.5rem 1rem !important;
        }
    </style>
</head>
<body class="bg-[#0A0F1E] text-slate-200 antialiased min-h-screen relative overflow-x-hidden font-sans">
    
    {{-- Ornamen Background --}}
    <div class="fixed inset-0 bg-gradient-to-br from-[#0A0F1E] via-[#0F1E3D] to-[#1E3A8A] z-0"></div>
    <div class="fixed top-1/4 left-1/4 w-96 h-96 bg-primary-500/20 rounded-full blur-3xl z-0"></div>

    {{-- Container Utama --}}
    <div class="relative z-10 w-full max-w-2xl mx-auto py-12 px-4 sm:px-6">
        
        {{-- Header --}}
        <div class="text-center mb-8">
            <a href="{{ route('beranda') }}" class="inline-flex items-center gap-2 mb-4">
                <div class="w-10 h-10 rounded-xl bg-primary-600 flex items-center justify-center shadow-lg">
                    <span class="text-white font-extrabold text-xl">A</span>
                </div>
                <span class="font-extrabold text-2xl text-white">AYO SaaS</span>
            </a>
            <h1 class="text-2xl font-bold text-white mb-2">Daftarkan Pemda Anda</h1>
            <p class="text-sm text-slate-400">Mulai digitalisasi Musrenbang kewilayahan dalam hitungan menit.</p>
        </div>

        {{-- Form Card --}}
        <div class="bg-white/5 border border-white/10 rounded-2xl p-6 sm:p-8 backdrop-blur-xl shadow-2xl">
            @if ($errors->any())
                <div class="mb-4 p-3 bg-red-500/10 border border-red-500/20 rounded-lg text-sm text-red-400">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('saas.register.submit') }}" class="space-y-5">
                @csrf
                
                {{-- 1. Nama Pemda --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Instansi / Pemda <span class="text-red-400">*</span></label>
                    <input type="text" name="nama_pemda" value="{{ old('nama_pemda') }}" required placeholder="Contoh: Pemerintah Kota Surabaya" 
                           class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white placeholder-slate-500 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>

                {{-- 2. Tipe Daerah & Subdomain --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Tipe Daerah <span class="text-red-400">*</span></label>
                        <select name="label_induk" id="label_induk" data-searchable-select data-allow-empty="" data-placeholder="Pilih Tipe Daerah..." required class="w-full">
                            <option value=""></option>
                            <option value="Kota" {{ old('label_induk') == 'Kota' ? 'selected' : '' }}>Kota</option>
                            <option value="Kabupaten" {{ old('label_induk') == 'Kabupaten' ? 'selected' : '' }}>Kabupaten</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Subdomain <span class="text-red-400">*</span></label>
                        <div class="flex items-center bg-white/5 border border-white/10 rounded-lg overflow-hidden focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 transition">
                            <input type="text" name="subdomain" value="{{ old('subdomain') }}" required placeholder="surabaya" 
                                   class="w-full bg-transparent px-4 py-2.5 text-white focus:outline-none placeholder-slate-500">
                            <span class="bg-white/10 px-4 py-2.5 text-xs text-slate-400 border-l border-white/10">.ayo.test</span>
                        </div>
                    </div>
                </div>

                {{-- 3. Label Terminologi (3 Kolom) --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Label Wilayah <span class="text-red-400">*</span></label>
                        <select name="label_wilayah" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2.5 text-white text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 [&>option]:bg-slate-800">
                            <option value="Kecamatan">Kecamatan</option>
                            <option value="Kemantren">Kemantren (DIY)</option>
                            <option value="Kapanewon">Kapanewon (DIY)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Label Kelurahan <span class="text-red-400">*</span></label>
                        <select name="label_kelurahan" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2.5 text-white text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 [&>option]:bg-slate-800">
                            <option value="Kelurahan">Kelurahan</option>
                            <option value="Kalurahan">Kalurahan (DIY)</option>
                            <option value="Desa">Desa (Luar DIY)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Label Kampung <span class="text-red-400">*</span></label>
                        <select name="label_kampung" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2.5 text-white text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500 [&>option]:bg-slate-800">
                            <option value="Kampung">Kampung</option>
                            <option value="Padukuhan">Padukuhan (DIY)</option>
                            <option value="Dusun">Dusun (Luar DIY)</option>
                            <option value="Lingkungan">Lingkungan</option>
                        </select>
                    </div>
                </div>

                <hr class="border-white/10 my-6">

                {{-- 4. Data Admin --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Administrator <span class="text-red-400">*</span></label>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" required placeholder="Nama Lengkap" 
                           class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white placeholder-slate-500 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Email Administrator <span class="text-red-400">*</span></label>
                    <input type="email" name="admin_email" value="{{ old('admin_email') }}" required placeholder="admin@surabaya.go.id" 
                           class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white placeholder-slate-500 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Password Admin <span class="text-red-400">*</span></label>
                    <input type="password" name="admin_password" required minlength="6" placeholder="Minimal 6 karakter" 
                           class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white placeholder-slate-500 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                </div>

                {{-- Tombol Submit --}}
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 rounded-lg transition shadow-lg shadow-primary-600/30 mt-4">
                    Daftar & Buat Workspace
                </button>
                
                <p class="text-center text-xs text-slate-400 mt-4">
                    Sudah punya akun operator? <a href="{{ route('operator.masuk') }}" class="text-primary-400 hover:underline">Login di sini</a>
                </p>
            </form>
        </div>
    </div>

    {{-- Tom Select JS --}}
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof TomSelect !== 'undefined') {
                new TomSelect('#label_induk', {
                    create: false,
                    placeholder: 'Pilih Tipe Daerah...',
                    allowEmptyOption: false,
                    dropdownParent: 'body', // Agar dropdown tidak terpotong overflow hidden
                });
            }
        });
    </script>
</body>
</html>