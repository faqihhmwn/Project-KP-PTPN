<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold">Pengaturan Profil</h1>
        <p class="mt-1 text-gray-600">Perbarui data akun dan kata sandi Anda.</p>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-5 px-4 py-6">
        <div class="rounded-xl border border-gray-200 bg-white p-5 sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 sm:p-8">
            @include('profile.partials.update-password-form')
        </div>

        <div class="rounded-xl border border-red-200 bg-white p-5 sm:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
