<x-guest-layout>
    <x-slot name="judul">Lupa kata sandi</x-slot>
    <p class="mb-6 text-gray-600">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Kirim tautan</x-primary-button>
    </form>

    <p class="mt-5 text-center">
        <a class="rounded font-semibold text-emerald-800 underline underline-offset-2 hover:text-emerald-900" href="{{ route('login') }}">Kembali ke halaman masuk</a>
    </p>
</x-guest-layout>
