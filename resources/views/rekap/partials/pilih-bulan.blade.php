<div class="row mb-4">
    <div class="col-12 col-sm-6 col-lg-3">
        <label for="bulan" class="form-label">Bulan</label>
        <select name="bulan_id" id="bulan" class="form-select" required>
            <option value="">-- Pilih Bulan --</option>
            @foreach ($bulan as $b)
                <option value="{{ $b->id }}" @selected(($bulanTerpilih ?? null) == $b->id)>{{ $b->nama }}</option>
            @endforeach
        </select>
    </div>
</div>
