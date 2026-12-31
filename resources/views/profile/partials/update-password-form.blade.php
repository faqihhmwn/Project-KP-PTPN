<section>
    <header>
        <h2 class="text-lg font-bold">Ubah kata sandi</h2>
        <p class="mt-1 text-gray-600">Gunakan kata sandi yang panjang dan tidak dipakai di tempat lain.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" value="Kata sandi saat ini" class="mb-1" />
            <x-password-input id="update_password_current_password" name="current_password" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" value="Kata sandi baru" class="mb-1" />
            <x-password-input id="update_password_password" name="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" value="Ulangi kata sandi baru" class="mb-1" />
            <x-password-input id="update_password_password_confirmation" name="password_confirmation" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <x-primary-button>Simpan kata sandi</x-primary-button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 4000)"
                    role="status" class="font-semibold text-emerald-800">Kata sandi tersimpan.</p>
            @endif
        </div>
    </form>
</section>
