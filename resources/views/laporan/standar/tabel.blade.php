@use('App\Support\NamaBulan')

@include('laporan.partials.kepala-data', ['urlExport' => $jenis->route('export', request()->query())])

<div class="table-responsive sk-tabel">
    {{-- Kolom angka diratakan lewat CSS berdasarkan urutannya, jadi urutan kolom jangan diubah tanpa menyesuaikan kelas ini --}}
    <table class="table table-hover sk-kolom-4-angka">
        <thead>
            <tr>
                <th>No</th>
                <th>Unit</th>
                @include('laporan.standar.judul-kolom')
                <th>Bulan</th>
                <th>Tahun</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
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
                        <td><span class="sk-lencana sk-lencana-ok"><i class="bi bi-lock-fill"></i> Disetujui</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-secondary" disabled title="Periode ini sudah disetujui">Edit</button></td>
                    @else
                        <td><span class="sk-lencana sk-lencana-tunggu">Menunggu</span></td>
                        <td class="text-end">
                            <a href="#" class="btn btn-sm btn-outline-primary" role="button" data-bs-toggle="modal" data-bs-target="#editModal{{ $row->id }}">Edit</a>
                            @include('laporan.standar.modal-ubah')
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8">@include('laporan.partials.data-kosong')</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($data->hasPages())
    <div class="card-footer bg-transparent">
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
@endif
