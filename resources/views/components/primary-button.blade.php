<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-lg border px-5 py-2 font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 border-transparent bg-emerald-800 text-white hover:bg-emerald-900 focus-visible:ring-emerald-700']) }}>
    {{ $slot }}
</button>
