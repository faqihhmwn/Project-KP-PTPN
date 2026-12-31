<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-lg border px-5 py-2 font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 border-gray-300 bg-white text-gray-800 hover:bg-gray-100 focus-visible:ring-emerald-700 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
