@use('App\Support\NamaBulan')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ $jenis->route('export', request()->query()) }}" class="btn btn-outline-success" target="_blank">
        <i class="fas fa-file-excel"></i> Export Excel
    </a>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Unit</th>
                    @include('laporan.standar.judul-kolom')
                    <th>Bulan</th>
                    <th>Tahun</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $i => $row)
                    @php $disetujui = isset($approvals["{$row->unit_id}-{$row->bulan}-{$row->tahun}"]); @endphp
                    <tr>
                        <td>{{ $data->firstItem() + $i }}</td>
                        <td>{{ $row->unit->nama }}</td>
                        <td>{{ $row->subkategori->nama }}</td>
                        <td>{{ $row->jumlah }}</td>
                        <td>{{ NamaBulan::dari($row->bulan) }}</td>
                        <td>{{ $row->tahun }}</td>
                        @if ($disetujui)
                            <td><span class="badge bg-success">Disetujui</span></td>
                            <td><button class="btn btn-sm btn-secondary" disabled title="Periode ini sudah disetujui">Edit</button></td>
                        @else
                            <td><span class="badge bg-warning text-dark">Menunggu</span></td>
                            <td>
                                <a href="#" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal{{ $row->id }}">Edit</a>
                                @include('laporan.standar.modal-ubah')
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-center mt-3">
    {{ $data->links('pagination::bootstrap-5') }}
</div>
