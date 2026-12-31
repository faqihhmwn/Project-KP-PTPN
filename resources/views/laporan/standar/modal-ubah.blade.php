<div class="modal fade" id="editModal{{ $row->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $row->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form action="{{ $jenis->route('update', $row->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel{{ $row->id }}">Edit Laporan {{ $jenis->judul() }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Unit</label>
                        <input type="text" class="form-control" value="{{ $row->unit->nama }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subkategori</label>
                        <input type="text" class="form-control" value="{{ $row->subkategori->nama }}" disabled>
                    </div>
                    <div class="row gx-3">
                        <div class="col-6 mb-3">
                            <label class="form-label">Bulan</label>
                            <input type="text" class="form-control" value="{{ App\Support\NamaBulan::dari($row->bulan) }}" disabled>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Tahun</label>
                            <input type="text" class="form-control" value="{{ $row->tahun }}" disabled>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="jumlah{{ $row->id }}" class="form-label">Jumlah</label>
                        <input type="number" name="jumlah" id="jumlah{{ $row->id }}" class="form-control sk-input-angka" inputmode="numeric" min="0" value="{{ $row->jumlah }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
