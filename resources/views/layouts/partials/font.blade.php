{{-- Source Sans 3 dimuat tanpa menahan tampilan; selama belum ada (atau tanpa internet) dipakai font sistem --}}
@foreach ([
    'index' => 'sha256-tXJfXfp6Ewt1ilPzLDtQnJV4hclT9XuaZUKyUvmyr+Q=',
    '600' => 'sha256-xAOSwUcRHrtNnkmKtlwcOMKktQy8OcB4PZjvlWm6zH4=',
    '700' => 'sha256-j6wiDGFims5/D+3N2KBykXxfgrr7QP4HMS5DlXDanB4=',
] as $berkas => $integritas)
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/{{ $berkas }}.css"
        integrity="{{ $integritas }}" crossorigin="anonymous" media="print" onload="this.media='all'">
@endforeach
