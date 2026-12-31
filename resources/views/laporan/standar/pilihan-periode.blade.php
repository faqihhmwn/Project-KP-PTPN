@use('App\Support\NamaBulan')

<div class="col-12 col-sm-6 col-lg-3">
    <label for="bulan_input" class="form-label">Bulan <span class="text-danger">*</span></label>
    <select name="bulan" id="bulan_input" class="form-select" required>
        <option value="">-- Pilih Bulan --</option>
        @foreach (NamaBulan::SEMUA as $nomor => $nama)
            <option value="{{ $nomor }}">{{ $nama }}</option>
        @endforeach
    </select>
</div>
<div class="col-12 col-sm-6 col-lg-3">
    <label for="tahun_input" class="form-label">Tahun <span class="text-danger">*</span></label>
    <select name="tahun" id="tahun_input" class="form-select" required>
        <option value="">-- Pilih Tahun --</option>
        @for ($t = date('Y'); $t >= 2020; $t--)
            <option value="{{ $t }}">{{ $t }}</option>
        @endfor
    </select>
</div>
