<?php

namespace App\Exports;

use App\Models\Obat;
use App\Models\RekapitulasiObat;
use App\Services\StokObatService;
use App\Support\NamaBulan;
use App\Support\RekapObatSebulan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Satu lembar rekapitulasi obat: satu baris per obat, dua kolom (keluar, masuk) per hari.
 */
class ObatBulananSheet implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    private const KOLOM_OBAT = ['No', 'Nama Obat', 'Jenis', 'Harga Satuan', 'Satuan', 'Unit', 'Tanggal Kadaluarsa', 'Catatan', 'Stok Awal'];

    private const KOLOM_TOTAL = ['Total Keluar', 'Total Masuk', 'Sisa Stok', 'Total Biaya'];

    private int $nomor = 0;

    private int $jumlahHari;

    public function __construct(private int $bulan, private int $tahun, private int $unitId)
    {
        $this->jumlahHari = Carbon::create($tahun, $bulan)->daysInMonth;
    }

    /**
     * Obat yang punya baris rekap di bulan ini. Obat yang sudah dihapus tetap
     * dilaporkan, tetapi hanya bila pernah dipakai di bulan ini.
     */
    public function collection(): Collection
    {
        $jumlahKeluar = RekapitulasiObat::where('unit_id', $this->unitId)
            ->where('tanggal', '>=', $this->tanggal(1))
            ->where('tanggal', '<', Carbon::create($this->tahun, $this->bulan)->addMonth()->toDateString())
            ->groupBy('obat_id')
            ->selectRaw('obat_id, sum(jumlah_keluar) as total')
            ->pluck('total', 'obat_id');

        $obats = Obat::withTrashed()
            ->with('unit')
            ->whereIn('id', $jumlahKeluar->keys())
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhereIn('id', $jumlahKeluar->filter(fn ($total) => $total > 0)->keys()))
            ->orderBy('id')
            ->get();

        return app(StokObatService::class)->rekapSebulan($obats, $this->bulan, $this->tahun);
    }

    public function headings(): array
    {
        $baris1 = self::KOLOM_OBAT;
        $baris2 = array_fill(0, count(self::KOLOM_OBAT), '');

        for ($hari = 1; $hari <= $this->jumlahHari; $hari++) {
            array_push($baris1, $hari, '');
            array_push($baris2, 'Keluar', 'Masuk');
        }

        return [[...$baris1, ...self::KOLOM_TOTAL], $baris2];
    }

    /**
     * @param  RekapObatSebulan  $rekap
     */
    public function map($rekap): array
    {
        $obat = $rekap->obat;
        $harian = [];

        for ($hari = 1; $hari <= $this->jumlahHari; $hari++) {
            // Hari tanpa transaksi dibiarkan kosong; nol hanya ditulis di stok dan total
            array_push($harian, $rekap->keluar($this->tanggal($hari)) ?: null, $rekap->masuk($this->tanggal($hari)) ?: null);
        }

        return [
            ++$this->nomor,
            $obat->nama_obat,
            $obat->jenis_obat ?? '-',
            $rekap->hargaBulanIni(),
            $obat->satuan,
            $obat->unit->nama ?? '-',
            $obat->expired_date?->format('d/m/Y') ?? '-',
            $obat->keterangan ?? '-',
            $rekap->stokAwal,
            ...$harian,
            $rekap->totalKeluar(),
            $rekap->totalMasuk(),
            $rekap->sisaStok(),
            $rekap->totalBiayaTercatat(),
        ];
    }

    public function styles(Worksheet $sheet): void
    {
        $huruf = fn (int $kolom) => Coordinate::stringFromColumnIndex($kolom);
        $kolomHariPertama = count(self::KOLOM_OBAT) + 1;
        $kolomTotalPertama = $kolomHariPertama + $this->jumlahHari * 2;
        $kolomTerakhir = $huruf($kolomTotalPertama + count(self::KOLOM_TOTAL) - 1);

        // Kolom selain tanggal hanya punya satu judul, jadi kedua baris judulnya digabung
        foreach ([...range(1, count(self::KOLOM_OBAT)), ...range($kolomTotalPertama, $kolomTotalPertama + count(self::KOLOM_TOTAL) - 1)] as $kolom) {
            $sheet->mergeCells("{$huruf($kolom)}1:{$huruf($kolom)}2");
        }
        for ($kolom = $kolomHariPertama; $kolom < $kolomTotalPertama; $kolom += 2) {
            $sheet->mergeCells("{$huruf($kolom)}1:{$huruf($kolom + 1)}1");
        }

        $sheet->getStyle("A1:$kolomTerakhir".$sheet->getHighestRow())->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => '000000']]],
        ]);
        $sheet->getStyle("A1:{$kolomTerakhir}2")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2196F3']],
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        ]);

        // Judul dan semua kolom identitas obat, termasuk Stok Awal, tetap terlihat saat digulir
        $sheet->freezePane($huruf($kolomHariPertama).'3');
    }

    public function title(): string
    {
        return 'Rekap '.NamaBulan::periode($this->bulan, $this->tahun);
    }

    private function tanggal(int $hari): string
    {
        return sprintf('%04d-%02d-%02d', $this->tahun, $this->bulan, $hari);
    }
}
