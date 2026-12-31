<table class="table sk-isian">
    <thead>
        <tr>
            @include('laporan.standar.judul-kolom')
        </tr>
    </thead>
    <tbody>
        @foreach ($subkategori as $sub)
            <tr>
                <td><label for="jumlah_isian{{ $sub->id }}">{{ $sub->nama }} <span class="text-danger">*</span></label></td>
                <td>
                    <input type="number" name="jumlah[{{ $sub->id }}]" id="jumlah_isian{{ $sub->id }}" class="form-control sk-input-angka" inputmode="numeric" min="0" value="" placeholder="0" required>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
