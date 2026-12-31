<?php

/*
| Hanya aturan yang dipakai aplikasi ini. Aturan lain memakai bahasa cadangan (Inggris).
*/
return [
    'after_or_equal' => ':Attribute tidak boleh sebelum :date.',
    'array' => ':Attribute harus berupa daftar.',
    'before_or_equal' => ':Attribute tidak boleh setelah :date.',
    'between' => [
        'numeric' => ':Attribute harus antara :min dan :max.',
    ],
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi saat ini salah.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'date_format' => 'Format :attribute tidak sesuai.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'exists' => ':Attribute yang dipilih tidak ditemukan.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'lowercase' => ':Attribute harus memakai huruf kecil semua.',
    'max' => [
        'array' => ':Attribute tidak boleh lebih dari :max baris.',
        'numeric' => ':Attribute tidak boleh lebih dari :max.',
        'string' => ':Attribute tidak boleh lebih dari :max karakter.',
    ],
    'min' => [
        'array' => ':Attribute minimal berisi :min baris.',
        'numeric' => ':Attribute tidak boleh kurang dari :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah digunakan.',

    'attributes' => [
        'bulan' => 'bulan',
        'end_date' => 'tanggal selesai',
        'expired_date' => 'tanggal kedaluwarsa',
        'harga_satuan' => 'harga satuan',
        'jenis_disabilitas' => 'jenis disabilitas',
        'jenis_obat' => 'jenis obat',
        'jumlah_masuk' => 'jumlah masuk',
        'login_as' => 'jenis akun',
        'nama_obat' => 'nama obat',
        'name' => 'nama',
        'obat_id' => 'obat',
        'password' => 'kata sandi',
        'saldo_awal_tahun' => 'saldo awal tahun',
        'start_date' => 'tanggal mulai',
        'stok_awal' => 'stok awal',
        'subkategori_id' => 'subkategori',
        'tanggal_masuk' => 'tanggal masuk',
        'total_dana_masuk' => 'total dana masuk',
        'unit_id' => 'unit',
    ],
];
