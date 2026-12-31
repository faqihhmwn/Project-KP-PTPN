{{--
    Isian nominal per kategori, untuk form baru maupun modal.
    Variabel: $kolom (nama isian), $awalanId (agar id unik), $nilai (per ID kategori; NULL untuk form kosong).
--}}
@foreach ($kategori as $k)
    <div class="col">
        <label class="form-label" for="{{ $awalanId.$k->id }}">{{ $k->nama }}</label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input type="text" inputmode="numeric" name="{{ $kolom }}[{{ $k->id }}]" id="{{ $awalanId.$k->id }}" class="form-control rupiah-input" min="0"
                @if ($nilai !== null) value="{{ number_format($nilai[$k->id] ?? 0, 0, ',', '.') }}" @endif required>
        </div>
    </div>
@endforeach
