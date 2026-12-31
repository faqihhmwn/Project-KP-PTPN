@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[2.75rem] rounded-lg border-gray-400 text-base text-gray-900 shadow-sm placeholder:text-gray-500 focus:border-emerald-700 focus:ring-emerald-700']) }}>
