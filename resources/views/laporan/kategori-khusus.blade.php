@extends('layouts.admin-lte.app')

@use('App\Support\NamaBulan')

@section('title', 'Laporan Kategori Khusus')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Laporan Kategori Khusus (Unit {{ $authUser->unit->nama ?? '' }})</h1>
            <p class="sk-sub">Data dicatat per nama pekerja, bukan per jumlah seperti laporan lainnya.</p>
        </div>
    </div>

    {{-- Notifikasi --}}
    @include('layouts.admin-lte.parts.pesan')

    {{-- Form Input User --}}
    <div class="card">
        <div class="card-header"><h2 class="sk-kartu-judul">Input Data Baru</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('laporan.kategori-khusus.store') }}">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">Unit</label><input type="text" class="form-control" value="{{ $authUser->unit->nama }}" disabled></div>
                    <div class="col-12 col-sm-6 col-lg-3"><label for="bulan" class="form-label">Bulan <span class="text-danger">*</span></label><select name="bulan" id="bulan" class="form-select" required><option value="">-- Pilih Bulan --</option>@foreach (NamaBulan::SEMUA as $b => $nama)<option value="{{$b}}">{{ $nama }}</option>@endforeach</select></div>
                    <div class="col-12 col-sm-6 col-lg-3"><label for="tahun" class="form-label">Tahun <span class="text-danger">*</span></label><select name="tahun" id="tahun" class="form-select" required><option value="">-- Pilih Tahun --</option>@for($t=date('Y');$t>=2020;$t--)<option value="{{$t}}">{{$t}}</option>@endfor</select></div>
                </div>
                
                <fieldset id="input-form-content" class="mt-3">
                    <div id="approval-status-alert" class="alert sk-terkunci" style="display: none;">Data untuk periode ini sudah disetujui dan tidak dapat diubah.</div>
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-sm-6 col-lg-3"><label for="subkategori_id_input" class="form-label">Subkategori <span class="text-danger">*</span></label><select name="subkategori_id" id="subkategori_id_input" class="form-select" required><option value="">-- Pilih Subkategori --</option>@foreach ($subkategoris as $sub)<option value="{{ $sub->id }}">{{ $sub->nama }}</option>@endforeach</select></div>
                        <div class="col-12 col-sm-6 col-lg-3"><label for="nama" class="form-label">Nama Pekerja <span class="text-danger">*</span></label><input type="text" name="nama" class="form-control" placeholder="Masukkan nama..." required></div>
                        <div class="col-12 col-sm-6 col-lg-3"><label for="status" class="form-label">Status <span class="text-danger">*</span></label><select name="status" class="form-select" required><option value="">-- Pilih Status --</option><option value="Pekerja Tetap">Pekerja Tetap</option><option value="PKWT">PKWT</option><option value="Honor">Honor</option><option value="OS">OS</option></select></div>
                        <div class="col-12 col-sm-6 col-lg-3" id="jenisDisabilitasGroup" style="display: none;"><label class="form-label">Jenis Disabilitas <span class="text-danger">*</span></label><select name="jenis_disabilitas" id="jenis_disabilitas_input" class="form-select"><option value="">-- Pilih Jenis --</option><option value="Fisik">Fisik</option><option value="Intelektual">Intelektual</option><option value="Sensorik">Sensorik</option><option value="Mental">Mental</option></select></div>
                        <div class="col-12 col-lg-6" id="keteranganGroup" style="display: none;"><label class="form-label">Keterangan</label><input type="text" name="keterangan" class="form-control" placeholder="Masukkan keterangan..."></div>
                        <div class="col-12 sk-aksi sk-aksi-penuh"><button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button></div>
                    </div>
                </fieldset>
            </form>
        </div>
    </div>
    
    {{-- Fitur Filter --}}
    <div class="card">
        <div class="card-body border-bottom">
            <form id="filter-form" method="GET" action="{{ route('laporan.kategori-khusus.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">Unit</label><input type="text" class="form-control" value="{{ $authUser->unit->nama }}" disabled></div>
                <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">Filter Bulan</label><select name="bulan" class="form-select"><option value="">Semua Bulan</option>@foreach (NamaBulan::SEMUA as $b => $nama)<option value="{{ $b }}" {{ $bulan == $b ? 'selected' : '' }}>{{ $nama }}</option>@endforeach</select></div>
                <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">Filter Tahun</label><select name="tahun" class="form-select"><option value="">Semua Tahun</option>@for ($y = date('Y'); $y >= 2020; $y--)<option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>@endfor</select></div>
                <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">Filter Subkategori</label><select name="subkategori_id" id="filter_subkategori_id" class="form-select"><option value="">Semua Subkategori</option>@foreach ($subkategoris as $sub)<option value="{{ $sub->id }}" {{ $subkategoriId == $sub->id ? 'selected' : '' }}>{{ $sub->nama }}</option>@endforeach</select></div>
                <div class="col-12 col-sm-6 col-lg-3" id="filterJenisDisabilitasGroup" style="display: none;"><label class="form-label">Filter Jenis Disabilitas</label><select name="jenis_disabilitas" class="form-select"><option value="">Semua Jenis</option><option value="Fisik" {{ $jenisDisabilitas == 'Fisik' ? 'selected' : '' }}>Fisik</option><option value="Intelektual" {{ $jenisDisabilitas == 'Intelektual' ? 'selected' : '' }}>Intelektual</option><option value="Sensorik" {{ $jenisDisabilitas == 'Sensorik' ? 'selected' : '' }}>Sensorik</option><option value="Mental" {{ $jenisDisabilitas == 'Mental' ? 'selected' : '' }}>Mental</option></select></div>
                <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">Filter Status</label><select name="status" class="form-select"><option value="">Semua Status</option><option value="Pekerja Tetap" {{$status == 'Pekerja Tetap' ? 'selected' : ''}}>Pekerja Tetap</option><option value="PKWT" {{$status == 'PKWT' ? 'selected' : ''}}>PKWT</option><option value="Honor" {{$status == 'Honor' ? 'selected' : ''}}>Honor</option><option value="OS" {{$status == 'OS' ? 'selected' : ''}}>OS</option></select></div>
                <div class="col-12 col-sm-6 col-lg-3"><label class="form-label">Cari Nama</label><input type="text" name="search_name" class="form-control" placeholder="Masukkan nama..." value="{{ $searchName }}"></div>
                <div class="col-12 col-sm-6 col-lg-3 d-grid"><button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Tampilkan</button></div>
            </form>
        </div>

        {{-- Diisi ulang lewat AJAX saat filter dikirim atau pindah halaman --}}
        <div id="data-content-container">
            @include('laporan.partials.kategori-khusus_table')
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // AJAX
    function fetchData(url) {
        $.ajax({
            url: url,
            success: function(data) {
                $('#data-content-container').html(data);
                window.history.pushState({ path: url }, '', url);
            }
        });
    }

    $(document).on('click', '#data-content-container .pagination a', function(event) {
        event.preventDefault(); 
        fetchData($(this).attr('href'));
    });

    $('#filter-form').on('submit', function(event) {
        event.preventDefault();
        var url = $(this).attr('action') + '?' + $(this).serialize();
        fetchData(url);
    });

    // Form Dinamis dan Validasi Approval
    const bulanSelect = document.getElementById('bulan');
    const tahunSelect = document.getElementById('tahun');
    const formContent = document.getElementById('input-form-content'); 
    const statusAlert = document.getElementById('approval-status-alert');
    const approvals = @json($approvals ?? []);
    const unitId = {{ $authUser->unit_id }};

    function checkApprovalStatus() {
        if (!bulanSelect.value || !tahunSelect.value) {
            formContent.disabled = false;
            statusAlert.style.display = 'none';
            return;
        }
        const key = `${unitId}-${bulanSelect.value}-${tahunSelect.value}`;
        if (approvals[key]) {
            formContent.disabled = true;
            statusAlert.style.display = 'block';
        } else {
            formContent.disabled = false;
            statusAlert.style.display = 'none';
        }
    }

    if(bulanSelect && tahunSelect) {
        bulanSelect.addEventListener('change', checkApprovalStatus);
        tahunSelect.addEventListener('change', checkApprovalStatus);
        checkApprovalStatus();
    }
    
    // Logika untuk menampilkan field kondisional
    function setupDynamicFields(containerSelector) {
        const container = document.querySelector(containerSelector);
        if (!container) return;
        // Kelas di modal Edit diakhiri ID datanya, misalnya jenis-disabilitas-group-12
        const subSelect = container.querySelector('.edit-subkategori, #subkategori_id_input');
        const jenisGroup = container.querySelector('[class*="jenis-disabilitas-group-"], #jenisDisabilitasGroup');
        const ketGroup = container.querySelector('[class*="keterangan-group-"], #keteranganGroup');
        const jenisInput = container.querySelector('[class*="jenis-disabilitas-input-"], #jenis_disabilitas_input');

        function toggleFields() {
            if (!subSelect) return;
            const val = parseInt(subSelect.value);
            const isDisabilitas = (val === 82);
            
            if(jenisGroup) jenisGroup.style.display = isDisabilitas ? 'block' : 'none';
            if(jenisInput) jenisInput.required = isDisabilitas;
            if(ketGroup) ketGroup.style.display = [82, 83, 84, 85].includes(val) ? 'block' : 'none';
        }
        if(subSelect) {
            subSelect.addEventListener('change', toggleFields);
            toggleFields();
        }
    }
    
    setupDynamicFields('body');
    $(document).on('shown.bs.modal', '.modal', function () {
        setupDynamicFields(`#${this.id}`);
    });

    const filterSubSelect = document.getElementById('filter_subkategori_id');
    const filterJenisGroup = document.getElementById('filterJenisDisabilitasGroup');
    function toggleFilterFields() {
        if (!filterSubSelect) return;
        const val = parseInt(filterSubSelect.value);
        filterJenisGroup.style.display = (val === 82) ? 'block' : 'none';
    }
    filterSubSelect.addEventListener('change', toggleFilterFields);
    toggleFilterFields();
});
</script>
@endpush
