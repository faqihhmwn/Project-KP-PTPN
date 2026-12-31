<x-guest-layout>
    <x-slot name="judul">Konfirmasi kata sandi</x-slot>
    <p class="mb-6 text-gray-600">Halaman ini dilindungi. Masukkan kata sandi Anda untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Kata sandi" class="mb-1" />
            <x-password-input id="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Lanjutkan</x-primary-button>
    </form>
</x-guest-layout>
