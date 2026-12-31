<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/sidebar/logo-ptpn.png') }}">

    @include('layouts.partials.font')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-start p-3 sm:p-6 md:justify-center">
        <main class="grid w-full max-w-md overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm md:max-w-4xl md:grid-cols-[5fr_6fr]">
            {{-- Identitas aplikasi: pita ringkas di HP, panel samping mulai dari tablet --}}
            <div class="flex items-center gap-4 bg-emerald-900 p-4 text-white md:flex-col md:items-start md:justify-between md:p-10">
                <a href="/" class="shrink-0 rounded-lg bg-white p-2 md:p-3">
                    <x-application-logo class="h-9 w-auto md:h-20" />
                </a>
                <div>
                    <p class="text-lg font-bold leading-tight md:text-3xl">Simpelkes <span class="block md:mt-1 md:text-xl md:font-semibold">PTPN I Regional 7</span></p>
                    <p class="mt-3 hidden text-lg text-emerald-50 md:block">
                        Sistem pelaporan kesehatan, obat, dan biaya kesehatan untuk seluruh unit.
                    </p>
                </div>
            </div>

            <div class="p-5 sm:p-8 md:p-10">
                @isset($judul)
                    <h1 class="mb-1 text-2xl font-bold">{{ $judul }}</h1>
                @endisset
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
