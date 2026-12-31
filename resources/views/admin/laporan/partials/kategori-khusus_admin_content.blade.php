<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('laporan.kategori-khusus.export', request()->query()) }}" class="btn btn-outline-success" target="_blank">
        <i class="fas fa-file-excel"></i> Export Excel
    </a>
</div>

{{-- BAGIAN TABEL DATA --}}
<div class="card">
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Unit</th>
                    <th>Subkategori</th>
                    <th>Nama</th>
                    <th>Status</th>
                    <th>Jenis Disabilitas</th>
                    <th>Keterangan</th>
                    <th>Bulan</th>
                    <th>Tahun</th>
                    <th>Status Persetujuan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data as $i => $item)
                @php $isRowApproved = isset($approvals[$item->unit_id . '-' . $item->bulan . '-' . $item->tahun]); @endphp
                <tr>
                    <td>{{ $data->firstItem() + $i }}</td>
                    <td>{{ $item->unit->nama ?? '-' }}</td>
                    <td>{{ $item->subkategori?->nama ?? 'Tidak Diketahui' }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ $item->status }}</td>
                    <td>{{ $item->jenis_disabilitas ?? '-' }}</td>
                    <td>{{ $item->keterangan ?? '-' }}</td>
                    <td>{{ App\Support\NamaBulan::dari($item->bulan) }}</td>
                    <td>{{ $item->tahun }}</td>
                    <td>
                        @if($isRowApproved)
                        <span class="badge bg-success">Disetujui</span>
                        @else
                        <span class="badge bg-warning text-dark">Menunggu</span>
                        @endif
                    </td>
                    <td class="d-flex flex-wrap gap-2">
                        @if ($isRowApproved)
                            <button class="btn btn-sm btn-secondary" disabled title="Batalkan persetujuan terlebih dahulu">Edit</button>
                        @else
                            <a href="#" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->id }}">Edit</a>
                        @endif
                    </td>
                </tr>
                @if (! $isRowApproved)
                    @include('admin.laporan.modal.modal-kategori-khusus')
                @endif
                @empty
                <tr>
                    <td colspan="11" class="text-center">Belum ada data.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-center mt-3">
    {{ $data->links('pagination::bootstrap-5') }}
</div>
