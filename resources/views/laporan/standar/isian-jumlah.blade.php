<table class="table table-bordered">
    <thead>
        <tr>
            @include('laporan.standar.judul-kolom')
        </tr>
    </thead>
    <tbody>
        @foreach ($subkategori as $sub)
            <tr>
                <td>{{ $sub->nama }} <span class="text-danger">*</span></td>
                <td>
                    <input type="number" name="jumlah[{{ $sub->id }}]" class="form-control" min="0" value="" placeholder="Masukkan jumlah..." required>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
