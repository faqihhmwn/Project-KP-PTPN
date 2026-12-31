<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Obat;
use App\Models\PenerimaanObat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

class PenerimaanObatController extends Controller
{

    public function store(Request $request)
    {
        \Log::info('🔍 MASUK KE store()', $request->all());

        if (!Auth::check()) {
            \Log::warning('❌ User tidak login');
            return response()->json([
                'success' => false,
                'message' => '❌ Tidak ada user yang login'
            ], 401);
        }

        $validated = Validator::make($request->all(), [
            'obat_id' => 'required|exists:obats,id',
            'jumlah_masuk' => 'required|integer|min:1',
            'tanggal_masuk' => 'required|date',
        ]);

        if ($validated->fails()) {
            \Log::error('❌ Validasi gagal:', $validated->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => '❌ Validasi gagal',
                'errors' => $validated->errors()
            ], 422);
        }

        // Stok hanya boleh ditambahkan ke obat milik unit sendiri
        if ((int) Obat::whereKey($request->obat_id)->value('unit_id') !== $this->unitIdPengguna()) {
            return response()->json([
                'success' => false,
                'message' => 'Obat ini bukan milik unit Anda.'
            ], 403);
        }

        $tanggalMasuk = \Carbon\Carbon::parse($request->tanggal_masuk);
        $lockKey = 'obat_validasi_' . $tanggalMasuk->year . '_' . $tanggalMasuk->month;

        if (\Storage::exists('validasi/' . $lockKey . '.lock')) {
            \Log::info('🔒 Data sudah divalidasi, tidak bisa tambah');
            return response()->json([
                'success' => false,
                'message' => '❌ Data bulan ini telah divalidasi dan dikunci.'
            ], 403);
        }

        try {
            $penerimaan = PenerimaanObat::updateOrCreate(
                [
                    'obat_id' => $request->obat_id,
                    'tanggal_masuk' => $request->tanggal_masuk,
                    'unit_id' => Auth::user()->unit_id,
                ],
                [
                    'jumlah_masuk' => $request->jumlah_masuk,
                    'user_id' => Auth::id(),
                    'admin_id' => null,
                ]
            );

            \Log::info('✅ Penerimaan berhasil disimpan');
            return response()->json([
                'success' => true,
                'message' => '✅ Penerimaan obat berhasil disimpan.'
            ]);
        } catch (\Exception $e) {
            \Log::error('❌ ERROR DB: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => '❌ Gagal menyimpan ke database.',
            ], 500);
        }
    }
}
