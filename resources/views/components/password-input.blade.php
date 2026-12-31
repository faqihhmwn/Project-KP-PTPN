{{-- Isian kata sandi dengan tombol lihat/sembunyikan. Tanpa JavaScript tetap berfungsi sebagai isian biasa --}}
<div x-data="{ lihat: false }" class="relative">
    <x-text-input type="password" x-bind:type="lihat ? 'text' : 'password'" {{ $attributes->merge(['class' => 'block w-full pr-12']) }} />
    <button type="button" x-cloak x-on:click="lihat = ! lihat" x-bind:aria-pressed="lihat.toString()"
        x-bind:aria-label="lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" x-bind:title="lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
        class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-lg text-gray-600 hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-700">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" />
            <circle cx="12" cy="12" r="3" />
            <path x-show="lihat" d="M4 4l16 16" />
        </svg>
    </button>
</div>
