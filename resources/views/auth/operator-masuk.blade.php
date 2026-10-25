@extends('layouts.auth')

@section('title', 'Masuk Operator — AYO')

@section('content')
    <h2 class="text-xl font-semibold text-gray-900 mb-1">Masuk sebagai Operator</h2>
    <p class="text-sm text-gray-600 mb-6">Gunakan email dan password yang diberikan administrator.</p>

    <form method="POST" action="{{ route('operator.masuk.submit') }}">
        @csrf

        <div class="mb-4">
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input type="email"
                   name="email"
                   id="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div class="mb-4">
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input type="password"
                   name="password"
                   id="password"
                   required
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div class="mb-6">
            <label class="inline-flex items-center text-sm text-gray-700">
                <input type="checkbox" name="remember" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                <span class="ml-2">Ingat saya</span>
            </label>
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 transition">
            Masuk
        </button>
    </form>

    <div class="mt-6 pt-6 border-t border-gray-100 text-center">
        <a href="{{ route('warga.masuk') }}" class="text-sm text-gray-600 hover:text-gray-900">
            ← Masuk sebagai warga
        </a>
    </div>
@endsection