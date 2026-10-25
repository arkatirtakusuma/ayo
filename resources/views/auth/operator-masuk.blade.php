<x-layouts.auth title="Masuk Operator — AYO">

    <x-card>
        <div class="text-center mb-6">
            <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-4">
                <i data-lucide="user" class="w-6 h-6 text-slate-600"></i>
            </div>
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900 mb-1">Masuk sebagai Operator</h2>
            <p class="text-sm text-slate-500">Gunakan email dan password yang diberikan administrator.</p>
        </div>

        <form method="POST" action="{{ route('operator.masuk.submit') }}">
            @csrf

            <div class="mb-4">
                <x-input name="email" label="Email" type="email" :required="true" icon="mail" placeholder="nama@jogjakota.go.id" />
            </div>

            <div class="mb-4">
                <x-input name="password" label="Password" type="password" :required="true" icon="lock" />
            </div>

            <div class="mb-6">
                <label class="inline-flex items-center text-sm text-slate-700">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <span class="ml-2">Ingat saya</span>
                </label>
            </div>

            <x-button type="submit" variant="primary" size="lg" class="w-full">
                Masuk
            </x-button>
        </form>

        <div class="mt-6 pt-6 border-t border-slate-100 text-center">
            <a href="{{ route('warga.masuk') }}" class="text-sm text-slate-600 hover:text-primary-600 transition">
                ← Masuk sebagai warga
            </a>
        </div>
    </x-card>

</x-layouts.auth>