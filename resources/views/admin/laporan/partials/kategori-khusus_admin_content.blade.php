@include('laporan.partials.kepala-data', [
    'urlExport' => route('laporan.kategori-khusus.export', request()->query()),
    'adalahAdmin' => true,
])

<div class="table-responsive sk-tabel">
    <table class="table table-hover">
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
                <th>Persetujuan</th>
                <th class="text-end">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $i => $item)
                @php $isRowApproved = isset($approvals[$item->unit_id.'-'.$item->bulan.'-'.$item->tahun]); @endphp
                <tr>
                    <td>{{ $data->firstItem() + $i }}</td>
                    <td class="sk-tetap">{{ $item->unit->nama ?? '-' }}</td>
                    <td>{{ $item->subkategori?->nama ?? 'Tidak Diketahui' }}</td>
                    <td class="fw-semibold">{{ $item->nama }}</td>
                    <td class="sk-tetap">{{ $item->status }}</td>
                    <td>{{ $item->jenis_disabilitas ?? '-' }}</td>
                    <td>{{ $item->keterangan ?? '-' }}</td>
                    <td>{{ App\Support\NamaBulan::dari($item->bulan) }}</td>
                    <td>{{ $item->tahun }}</td>
                    <td>
                        @if ($isRowApproved)
                            <span class="sk-lencana sk-lencana-ok"><i class="bi bi-lock-fill"></i> Disetujui</span>
                        @else
                            <span class="sk-lencana sk-lencana-tunggu">Menunggu</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if ($isRowApproved)
                            <button class="btn btn-sm btn-secondary" disabled title="Batalkan persetujuan terlebih dahulu">Edit</button>
                        @else
                            <a href="#" class="btn btn-sm btn-outline-primary" role="button" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->id }}">Edit</a>
                            @include('admin.laporan.modal.modal-kategori-khusus')
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="11">@include('laporan.partials.data-kosong')</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($data->hasPages())
    <div class="card-footer bg-transparent">
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
@endif
