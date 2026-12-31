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
        <div class="min-h-screen">
            <div class="bg-emerald-950 text-white">
                <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-2">
                    <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
                        <span class="shrink-0 rounded-md bg-white px-1.5 py-1"><x-application-logo class="h-7 w-auto" /></span>
                        <span class="min-w-0 truncate font-bold leading-tight">Simpelkes <span class="block text-sm font-normal text-emerald-100">PTPN I Regional 7</span></span>
                    </a>
                    <a href="{{ route('dashboard') }}" class="inline-flex min-h-[2.75rem] shrink-0 items-center rounded-lg px-3 font-semibold hover:bg-white/10">
                        <span aria-hidden="true" class="me-1">&larr;</span> Dashboard
                    </a>
                </div>
            </div>

            @isset($header)
                <header class="mx-auto max-w-3xl px-4 pt-6">
                    {{ $header }}
                </header>
            @endisset

            <main>
                {{ $slot }}
            </main>
        </div>

        @stack('scripts')
    </body>
</html>
