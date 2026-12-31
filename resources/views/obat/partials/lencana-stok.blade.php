{{-- Angka stok beserta keterangannya. Batasnya sama dengan data-stok-status di tabel rekapitulasi --}}
<span class="sk-stok">
    @if ($stok <= 0)
        <span class="sk-lencana sk-lencana-bahaya">Habis</span>
    @elseif ($stok <= 10)
        <span class="sk-lencana sk-lencana-bahaya">Hampir habis</span>
    @elseif ($stok <= 50)
        <span class="sk-lencana sk-lencana-tunggu">Menipis</span>
    @endif
    <strong class="sk-angka">{{ number_format($stok, 0, ',', '.') }}</strong>
</span>
