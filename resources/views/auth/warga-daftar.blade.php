<x-layouts.auth>
    <div class="w-full max-w-lg mx-auto">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-white mb-2">Daftar Akun Warga</h1>
            <p class="text-sm text-slate-400">Lengkapi data diri sesuai KTP untuk validasi wilayah.</p>
        </div>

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

                {{-- 6. Password --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Password <span class="text-red-400">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2.5 text-white focus:border-primary-500">
                </div>

                {{-- 7. Kelurahan (Dinamis berdasarkan Tenant) --}}
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">{{ label_kelurahan() }} <span class="text-red-400">*</span></label>
                    <select name="id_wilayah" id="kelurahan" required class="w-full bg-white/5 border border-white/10 rounded-lg px-4 py-2 text-white focus:border-primary-500" data-searchable-select data-allow-empty="false" data-placeholder="Pilih {{ label_kelurahan() }}...">
                        <option value=""></option>
                        @php
                            $currentTenantId = app()->bound('tenant') ? app('tenant')->id : 1;
                            $kecamatans = \App\Models\Wilayah::where('tenant_id', $currentTenantId)
                                ->where('level', 'KECAMATAN')
                                ->where('aktif', true)
                                ->with(['anak' => function($q) {
                                    $q->where('level', 'KELURAHAN')->where('aktif', true)->orderBy('nama');
                                }])
                                ->orderBy('nama')
                                ->get();
                        @endphp

                        @foreach($kecamatans as $kec)
                            <optgroup label="{{ $kec->nama }}">
                                @foreach($kec->anak as $kel)
                                    <option value="{{ $kel->id }}" class="text-slate-900">{{ $kel->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                {{-- Tombol Submit --}}
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-lg px-4 py-3 mt-4 transition shadow-lg shadow-primary-600/30">
                    Daftar & Kirim OTP
                </button>

                <p class="text-center text-xs text-slate-400 mt-4">
                    Sudah punya akun? <a href="{{ route('warga.masuk') }}" class="text-primary-400 hover:underline">Masuk di sini</a>
                </p>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        document.getElementById('kecamatan').addEventListener('change', function() {
            const kecId = this.value;
            const kelSelect = document.getElementById('kelurahan');
            kelSelect.innerHTML = '<option value="" class="text-slate-900">Memuat...</option>';
            
            if (!kecId) {
                kelSelect.innerHTML = '<option value="" class="text-slate-900">Pilih Kecamatan Dulu</option>';
                return;
            }

            fetch(`/api/wilayah/kelurahan/${kecId}`)
                .then(res => res.json())
                .then(data => {
                    kelSelect.innerHTML = '<option value="" class="text-slate-900">Pilih Kelurahan...</option>';
                    data.forEach(kel => {
                        kelSelect.innerHTML += `<option value="${kel.id}" class="text-slate-900">${kel.nama}</option>`;
                    });
                });
        });
    </script>
    @endpush
</x-layouts.auth>