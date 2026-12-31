{{--
    Kerangka halaman aplikasi (AdminLTE 4 + Bootstrap 5) untuk unit dan admin.
    Halaman login dan profil memakai layouts/app dan layouts/guest (Tailwind).
--}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/sidebar/logo-ptpn.png') }}">

    @include('layouts.partials.font')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/styles/overlayscrollbars.min.css"
        integrity="sha256-tZHrRjVqNSRyWg2wbppGnT833E/Ys0DHWGwT04GiqQg=" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        integrity="sha256-9kPW/n5nn53j4WMRYAxe9c1rCY96Oogo/MKSVdKzPmI=" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/adminlte.css') }}">
    {{-- Tema aplikasi; harus sesudah AdminLTE. Tanggal berkas dipakai agar cache browser ikut diperbarui --}}
    <link rel="stylesheet" href="{{ asset('assets/css/simpelkes.css') }}?v={{ @filemtime(public_path('assets/css/simpelkes.css')) }}">
    @stack('styles')
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        @include('layouts.admin-lte.parts.header')
        @include('layouts.admin-lte.parts.sidebar')

        <main class="app-main">
            <div class="sk-halaman">
                @yield('content')
            </div>
        </main>

        @include('layouts.admin-lte.parts.footer')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/browser/overlayscrollbars.browser.es6.min.js"
        integrity="sha256-dghWARbRe2eLlIJ56wNB+b760ywulqK3DzZYEpsg2fQ=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
        integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"
        integrity="sha384-0pUGZvbkm6XF6gxjEnlmuGrJXVbNuzT9qBBavbLwCsOGabYfZo0T0to5eqruptLy" crossorigin="anonymous"></script>
    <script src="{{ asset('assets/js/adminlte.js') }}"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.querySelector('.sidebar-wrapper');
            // Lewat window agar tidak error saat CDN gagal dimuat; sidebar tetap bisa digulir biasa
            const buatScrollbar = window.OverlayScrollbarsGlobal?.OverlayScrollbars;

            if (sidebar && buatScrollbar) {
                buatScrollbar(sidebar, {
                    scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
