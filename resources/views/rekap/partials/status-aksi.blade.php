{{-- Dua sel terakhir setiap baris bulan: status validasi dan tombolnya. Variabel: $row, $slug --}}
<td class="sk-tengah">
    @if ($row['validasi'])
        <span class="sk-lencana sk-lencana-ok"><i class="bi bi-lock-fill"></i> Tervalidasi</span>
    @else
        <span class="sk-lencana sk-lencana-tunggu">Belum divalidasi</span>
    @endif
</td>
<td>
    @if (empty($row['validasi']))
        <div class="sk-aksi-baris">
            <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#editModal{{ $row['bulan_id'] }}{{ $row['tahun'] }}">
                <i class="bi bi-pencil-square"></i> Edit
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#validasiModal{{ $row['bulan_id'] }}{{ $row['tahun'] }}">
                <i class="bi bi-lock-fill"></i> Validasi
            </button>
            <form action="{{ route("rekap.{$slug}.destroy", ['tahun' => $row['tahun'], 'bulan_id' => $row['bulan_id']]) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus semua data untuk bulan ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
            </form>
        </div>
    @else
        <span class="text-muted">Terkunci</span>
    @endif
</td>
