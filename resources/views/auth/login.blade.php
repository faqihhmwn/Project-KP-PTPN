<x-guest-layout>
    <x-slot name="judul">Masuk</x-slot>
    <p class="mb-6 text-gray-600">Gunakan akun unit atau akun admin Anda.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="login_as" value="Masuk sebagai" />
            <select id="login_as" name="login_as" class="mt-1 block min-h-[2.75rem] w-full rounded-lg border-gray-400 text-base text-gray-900 shadow-sm focus:border-emerald-700 focus:ring-emerald-700">
                <option value="user">Petugas Unit</option>
                <option value="admin" @selected(old('login_as') === 'admin')>Admin Pusat</option>
            </select>
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" class="mb-1" />
            <x-password-input id="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <label for="remember_me" class="inline-flex min-h-[2.75rem] items-center">
                <input id="remember_me" type="checkbox" class="h-5 w-5 rounded border-gray-400 text-emerald-800 focus:ring-emerald-700" name="remember">
                <span class="ms-2 text-gray-700">Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="rounded font-semibold text-emerald-800 underline underline-offset-2 hover:text-emerald-900" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <x-primary-button class="w-full">Masuk</x-primary-button>
    </form>
</x-guest-layout>
