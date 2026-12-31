<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-lg border px-5 py-2 font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 border-transparent bg-red-700 text-white hover:bg-red-800 focus-visible:ring-red-600']) }}>
    {{ $slot }}
</button>
