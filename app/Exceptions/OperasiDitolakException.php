<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permintaan ditolak oleh aturan bisnis. Pesannya ditujukan untuk pengguna,
 * jadi tidak boleh memuat rincian teknis.
 */
class OperasiDitolakException extends RuntimeException implements ShouldntReport
{
    protected int $status = Response::HTTP_CONFLICT;

    public function render(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $this->getMessage()], $this->status);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
