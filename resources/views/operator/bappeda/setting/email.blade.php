<x-layouts.operator title="Pengaturan Email — {{ pengaturan_umum()?->nama_aplikasi ?? 'AYO' }}" activeMenu="setting-email">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Pengaturan SMTP Email</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Konfigurasi server email untuk pengiriman OTP dan notifikasi pada tenant <strong>{{ app('tenant')->nama_pemda }}</strong>.
        </p>
    </div>

    @if (session('sukses'))
        <x-alert type="success" class="mb-4">{{ session('sukses') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Setting --}}
        <div class="lg:col-span-2 bg-white dark:bg-[#16171C] border border-slate-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
            <h2 class="text-base font-bold mb-4 flex items-center gap-2"><i data-lucide="mail" class="w-5 h-5 text-primary-500"></i> Konfigurasi Server Email</h2>
            
            <form action="{{ route('operator.bappeda.setting.email.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1.5 uppercase tracking-wider">Mailer</label>
                        <select name="mail_mailer" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5">
                            <option value="smtp" {{ old('mail_mailer', $config['mail_mailer'] ?? 'smtp') == 'smtp' ? 'selected' : '' }}>SMTP (Rekomendasi)</option>
                            <option value="log" {{ old('mail_mailer', $config['mail_mailer'] ?? '') == 'log' ? 'selected' : '' }}>Log (Testing)</option>
                            <option value="sendmail" {{ old('mail_mailer', $config['mail_mailer'] ?? '') == 'sendmail' ? 'selected' : '' }}>Sendmail</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1.5 uppercase tracking-wider">Enkripsi</label>
                        <select name="mail_encryption" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5">
                            <option value="tls" {{ old('mail_encryption', $config['mail_encryption'] ?? 'tls') == 'tls' ? 'selected' : '' }}>TLS</option>
                            <option value="ssl" {{ old('mail_encryption', $config['mail_encryption'] ?? '') == 'ssl' ? 'selected' : '' }}>SSL</option>
                            <option value="" {{ old('mail_encryption', $config['mail_encryption'] ?? '') === '' ? 'selected' : '' }}>None</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold mb-1.5 uppercase tracking-wider">Host</label>
                        <input type="text" name="mail_host" value="{{ old('mail_host', $config['mail_host'] ?? '') }}" placeholder="smtp.gmail.com" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1.5 uppercase tracking-wider">Port</label>
                        <input type="number" name="mail_port" value="{{ old('mail_port', $config['mail_port'] ?? '') }}" placeholder="587" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1.5 uppercase tracking-wider">Username (Email)</label>
                    <input type="text" name="mail_username" value="{{ old('mail_username', $config['mail_username'] ?? '') }}" placeholder="noreply@pemda.go.id" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5 uppercase tracking-wider">Password</label>
                    <input type="password" name="mail_password" placeholder="{{ !empty($config['mail_password']) ? '•••••••• (Biarkan kosong jika tidak ingin mengubah)' : 'Masukkan password/App Password' }}" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5">
                    <p class="text-[10px] text-slate-500 mt-1">Untuk Gmail, gunakan <strong>App Password</strong> (16 digit, bukan password akun Google). Password disimpan terenkripsi di database.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-100 dark:border-white/5">
                    <div>
                        <label class="block text-xs font-bold mb-1.5 uppercase tracking-wider">From Address</label>
                        <input type="email" name="mail_from_address" value="{{ old('mail_from_address', $config['mail_from_address'] ?? '') }}" placeholder="noreply@pemda.go.id" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1.5 uppercase tracking-wider">From Name</label>
                        <input type="text" name="mail_from_name" value="{{ old('mail_from_name', $config['mail_from_name'] ?? '') }}" placeholder="AYO — {{ app('tenant')->nama_pemda }}" class="w-full rounded-lg border border-slate-300 dark:border-white/10 bg-slate-50 dark:bg-[#0F1014] text-sm px-3 py-2.5">
                    </div>
                </div>

                <div class="pt-4 flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white px-6 py-2.5 rounded-lg font-bold text-sm shadow-md transition">
                        <i data-lucide="save" class="w-4 h-4"></i> Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>

        {{-- Panel Test --}}
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 rounded-2xl p-6">
                <h3 class="text-base font-bold text-blue-800 dark:text-blue-300 mb-2 flex items-center gap-2">
                    <i data-lucide="send" class="w-5 h-5"></i> Test Koneksi
                </h3>
                <p class="text-xs text-blue-700 dark:text-blue-400 mb-4">
                    Kirim email percobaan untuk memverifikasi konfigurasi di atas.
                </p>
                <form action="{{ route('operator.bappeda.setting.email.test') }}" method="POST">
                    @csrf
                    <input type="email" name="test_email" placeholder="email-tujuan@example.com" required class="w-full rounded-lg border border-blue-300 dark:border-blue-500/30 bg-white dark:bg-[#0F1014] text-sm px-3 py-2.5 mb-3">
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-bold text-sm">
                        Kirim Test Email
                    </button>
                </form>
            </div>

            <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-2xl p-6">
                <h3 class="text-sm font-bold text-amber-800 dark:text-amber-300 mb-2 flex items-center gap-2">
                    <i data-lucide="info" class="w-4 h-4"></i> Informasi
                </h3>
                <ul class="text-xs text-amber-700 dark:text-amber-400 space-y-1.5 list-disc list-inside">
                    <li>Pengaturan ini hanya berlaku untuk tenant <strong>{{ app('tenant')->nama_pemda }}</strong>.</li>
                    <li>Password disimpan dengan enkripsi <code>AES-256</code>.</li>
                    <li>Jika kosong, sistem akan menggunakan konfigurasi default dari <code>.env</code>.</li>
                </ul>
            </div>
        </div>
    </div>
</x-layouts.operator>