{{--
    Skrip halaman rekapitulasi obat, dipakai halaman unit dan admin.

    Variabel: $urlSimpan, $urlPenerimaan, $unitId (NULL untuk akun unit),
    $terkunci (bulan sudah divalidasi), $simpanOtomatis.

    Hitungan di sini hanya untuk tampilan. Server menghitung ulang stok dan biaya,
    serta menolak pemakaian yang melebihi stok atau periode yang sudah dikunci.
--}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const URL_SIMPAN = @json($urlSimpan);
        const URL_PENERIMAAN = @json($urlPenerimaan);
        const UNIT_ID = @json($unitId);
        const TERKUNCI = @json($terkunci);
        const SIMPAN_OTOMATIS = @json($simpanOtomatis);
        const CSRF = @json(csrf_token());

        const notif = document.getElementById('rekapNotif');
        const semuaBaris = document.querySelectorAll('tr[data-obat-row]');
        const angka = (nilai) => parseInt(nilai, 10) || 0;

        // berhasil: true = tersimpan, false = gagal, null = masih menyimpan
        function tampilkanPesan(pesan, berhasil) {
            notif.textContent = pesan;
            notif.classList.remove('d-none', 'alert-success', 'alert-danger', 'alert-info');
            notif.classList.add(berhasil === null ? 'alert-info' : (berhasil ? 'alert-success' : 'alert-danger'));
        }

        // Pesan gagal menetap sampai diklik atau ada simpan berikutnya
        notif.addEventListener('click', () => notif.classList.add('d-none'));

        async function kirim(url, isi) {
            let respons;

            try {
                respons = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF
                    },
                    body: JSON.stringify(UNIT_ID ? { ...isi, unit_id: UNIT_ID } : isi)
                });
            } catch (error) {
                throw new Error('Tidak dapat terhubung ke server. Periksa koneksi, lalu coba lagi.');
            }

            if ([401, 419].includes(respons.status)) {
                throw new Error('Sesi login sudah habis. Muat ulang halaman, lalu login kembali.');
            }

            const hasil = await respons.json().catch(() => ({}));

            if (!respons.ok) {
                const rincian = Object.values(hasil.errors ?? {}).flat().slice(0, 5).join(' ');
                throw new Error(rincian || (respons.status < 500 && hasil.message) || 'Terjadi kesalahan saat menyimpan data.');
            }

            return hasil;
        }

        // --- Pencarian ---
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', function() {
            const kata = this.value.toLowerCase();
            semuaBaris.forEach(baris => {
                const cocok = baris.dataset.obatName.includes(kata) || baris.dataset.obatJenis.includes(kata);
                baris.style.display = cocok ? '' : 'none';
            });
        });
        document.getElementById('clearSearchBtn').addEventListener('click', function() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
        });

        // --- Filter periode ---
        const filterForm = document.getElementById('filterForm');
        filterForm.querySelectorAll('[name="bulan"], [name="tahun"]').forEach(pilihan => {
            pilihan.addEventListener('change', () => filterForm.requestSubmit());
        });

        // --- Hitungan per baris ---
        function perbaruiBaris(baris) {
            let stok = angka(baris.dataset.stokAwal);
            let biaya = 0;

            baris.querySelectorAll('.daily-input').forEach(input => {
                stok += angka(input.dataset.jumlahMasuk) - angka(input.value);
                biaya += angka(input.value) * (parseFloat(input.dataset.hargaSatuan) || 0);
            });

            baris.querySelector('.sisa-stok').textContent = stok;
            baris.dataset.stokStatus = stok <= 0 ? 'habis' : (stok <= 10 ? 'kritis' : (stok <= 50 ? 'menipis' : 'aman'));
            baris.querySelector('.total-biaya strong').textContent = 'Rp ' + Math.round(biaya).toLocaleString('id-ID');
        }

        // Stok dicek hari demi hari: obat yang baru diterima tanggal 20 tidak bisa dipakai tanggal 5
        function stokMencukupi(baris, inputDiubah) {
            let stok = angka(baris.dataset.stokAwal);

            for (const input of baris.querySelectorAll('.daily-input')) {
                stok += angka(input.dataset.jumlahMasuk) - angka(input.value);

                if (stok < 0 && input.dataset.tanggal >= inputDiubah.dataset.tanggal) {
                    return false;
                }
            }

            return true;
        }

        // Simpan otomatis dikirim berurutan agar isian terakhir selalu yang tersimpan
        let antrean = Promise.resolve();

        function simpanOtomatis(baris, input, nilaiLama) {
            const jumlah = angka(input.value);

            antrean = antrean.then(async () => {
                tampilkanPesan('Menyimpan…', null);

                try {
                    await kirim(URL_SIMPAN, {
                        obat_id: angka(baris.dataset.obatRow),
                        tanggal: input.dataset.tanggal,
                        jumlah_keluar: jumlah
                    });
                    tampilkanPesan('Tersimpan otomatis.', true);
                } catch (error) {
                    // Jangan menimpa isian yang lebih baru
                    if (angka(input.value) === jumlah) {
                        input.value = nilaiLama;
                        input.dataset.nilaiLama = nilaiLama;
                        perbaruiBaris(baris);
                    }
                    tampilkanPesan('Gagal menyimpan. ' + error.message, false);
                }
            });
        }

        semuaBaris.forEach(baris => {
            baris.querySelectorAll('.daily-input').forEach(input => {
                input.addEventListener('focus', function() {
                    if (this.value === '0' && !this.readOnly) this.value = '';
                });
                input.addEventListener('blur', function() {
                    if (this.value.trim() === '') this.value = '0';
                });
                input.addEventListener('input', () => perbaruiBaris(baris));

                // Dicek setelah selesai mengetik, supaya "12" tidak ditolak saat baru tertulis "1"
                input.addEventListener('change', function() {
                    const nilaiLama = angka(this.dataset.nilaiLama);
                    this.value = Math.max(0, angka(this.value));

                    if (angka(this.value) > nilaiLama && !stokMencukupi(baris, this)) {
                        this.value = nilaiLama;
                        perbaruiBaris(baris);
                        alert('Pemakaian melebihi stok yang tersedia. Jumlah dikembalikan ke ' + nilaiLama + '.');
                        return;
                    }

                    perbaruiBaris(baris);

                    if (angka(this.value) !== nilaiLama) {
                        this.dataset.nilaiLama = this.value;
                        if (SIMPAN_OTOMATIS) simpanOtomatis(baris, this, nilaiLama);
                    }
                });
            });
        });

        if (TERKUNCI) return;

        // --- Simpan semua ---
        const simpanRekapBtn = document.getElementById('simpanRekapBtn');
        simpanRekapBtn.addEventListener('click', async function() {
            const isiTombol = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan…';

            try {
                await antrean;

                const bulk = [...document.querySelectorAll('.daily-input')].map(input => ({
                    obat_id: angka(input.dataset.obatId),
                    tanggal: input.dataset.tanggal,
                    jumlah_keluar: angka(input.value)
                }));
                const hasil = await kirim(URL_SIMPAN, { bulk });

                tampilkanPesan(hasil.message, true);
                setTimeout(() => location.reload(), 1000);
            } catch (error) {
                tampilkanPesan(error.message, false);
                notif.scrollIntoView({ block: 'center' });
                this.disabled = false;
            }

            this.innerHTML = isiTombol;
        });

        // --- Tambah stok ---
        const btnSimpanPenerimaan = document.getElementById('btnSimpanPenerimaan');
        btnSimpanPenerimaan.addEventListener('click', async function() {
            const isi = {
                obat_id: document.getElementById('obat_id_penerimaan').value,
                jumlah_masuk: document.getElementById('jumlah_masuk').value,
                tanggal_masuk: document.getElementById('tanggal_masuk').value
            };

            if (Object.values(isi).some(nilai => !nilai)) {
                alert('Semua kolom wajib diisi.');
                return;
            }

            // Penerimaan bersifat menambah, jadi klik ganda tidak boleh terkirim dua kali
            this.disabled = true;

            try {
                const hasil = await kirim(URL_PENERIMAAN, isi);
                alert(hasil.message);
                location.reload();
            } catch (error) {
                alert(error.message);
                this.disabled = false;
            }
        });
    });
</script>
