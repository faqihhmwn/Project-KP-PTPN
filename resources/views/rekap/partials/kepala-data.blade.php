{{-- Judul kartu data dan tombol export. Variabel: $ruteExport --}}
<div class="card-header">
    <h2 class="sk-kartu-judul">Data Tersimpan Tahun {{ $selectedTahun }}</h2>
    <form action="{{ route($ruteExport, ['tahun' => $selectedTahun]) }}" method="GET" class="sk-aksi sk-aksi-penuh">
        <input type="hidden" name="tahun" value="{{ $selectedTahun }}">
        <button type="submit" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </button>
    </form>
</div>
