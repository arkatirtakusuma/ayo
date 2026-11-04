<x-mail::message>
# Reset Password

Halo **{{ $user->name }}**,

Anda menerima email ini karena kami menerima permintaan untuk mereset password akun AYO Anda.

<x-mail::button :url="route('password.reset', ['token' => $token, 'email' => $user->email])">
Reset Password
</x-mail::button>

Tautan ini akan kedaluwarsa dalam 60 menit.

Jika Anda tidak merasa melakukan permintaan ini, abaikan saja email ini. Akun Anda tetap aman.

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>