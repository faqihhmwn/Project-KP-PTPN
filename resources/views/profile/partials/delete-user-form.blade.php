<section>
    <header>
        <h2 class="text-lg font-bold text-red-800">Hapus akun</h2>
        <p class="mt-1 text-gray-600">Akun yang dihapus tidak bisa dikembalikan. Unduh dulu data yang masih Anda perlukan.</p>
    </header>

    <x-danger-button class="mt-5" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">Hapus akun</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-5 sm:p-8">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold">Hapus akun ini secara permanen?</h2>
            <p class="mt-1 text-gray-600">Masukkan kata sandi untuk memastikan bahwa ini memang Anda.</p>

            <div class="mt-5">
                <x-input-label for="password" value="Kata sandi" class="mb-1" />
                <x-password-input id="password" name="password" />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                <x-danger-button>Hapus akun</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
