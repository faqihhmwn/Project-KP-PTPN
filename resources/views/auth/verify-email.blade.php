<x-guest-layout>
    <x-slot name="judul">Verifikasi email</x-slot>
    <p class="mb-6 text-gray-600">Buka tautan verifikasi yang kami kirim ke email Anda. Bila belum menerimanya, kirim ulang dari sini.</p>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-4" status="Tautan verifikasi baru sudah dikirim ke email Anda." />
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('verification.send') }}" class="grow">
            @csrf
            <x-primary-button class="w-full">Kirim ulang email verifikasi</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-secondary-button type="submit">Keluar</x-secondary-button>
        </form>
    </div>
</x-guest-layout>
