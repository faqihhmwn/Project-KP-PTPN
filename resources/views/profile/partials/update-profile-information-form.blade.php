<section>
    <header>
        <h2 class="text-lg font-bold">Informasi profil</h2>
        <p class="mt-1 text-gray-600">Nama ini tampil di menu, dan email dipakai untuk masuk.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="mt-2 text-gray-800">
                    Email Anda belum diverifikasi.
                    <button form="send-verification" class="rounded font-semibold text-emerald-800 underline underline-offset-2 hover:text-emerald-900">
                        Kirim ulang email verifikasi
                    </button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <x-auth-session-status class="mt-2" status="Tautan verifikasi baru sudah dikirim ke email Anda." />
                @endif
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <x-primary-button>Simpan</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 4000)"
                    role="status" class="font-semibold text-emerald-800">Profil tersimpan.</p>
            @endif
        </div>
    </form>
</section>
