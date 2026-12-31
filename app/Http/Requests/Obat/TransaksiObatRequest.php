<?php

namespace App\Http\Requests\Obat;

use App\Models\Obat;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Dasar untuk pemakaian dan penerimaan obat, oleh unit maupun admin.
 */
abstract class TransaksiObatRequest extends FormRequest
{
    /**
     * ID obat apa adanya dari kiriman; bentuknya belum tentu valid.
     */
    abstract protected function obatIds(): array;

    /**
     * Satu obat yang bukan haknya membatalkan seluruh kiriman.
     */
    public function authorize(): Response
    {
        $ids = collect($this->obatIds())->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))->map(fn ($id) => (int) $id)->unique();
        $obats = Obat::whereKey($ids)->get();

        // Tidak membedakan "tidak ada" dan "milik unit lain", agar ID obat unit lain tidak bisa ditebak
        $boleh = $obats->count() === $ids->count()
            && $obats->every(fn ($obat) => Gate::allows('update', $obat))
            && $this->sesuaiUnitTerpilih($obats);

        return $boleh
            ? Response::allow()
            : Response::deny('Obat tidak ditemukan atau bukan milik unit yang dipilih.');
    }

    /**
     * Admin memilih unit lebih dulu; obatnya harus milik unit itu.
     */
    private function sesuaiUnitTerpilih(Collection $obats): bool
    {
        return ! $this->filled('unit_id') || $obats->every(fn ($obat) => (string) $obat->unit_id === (string) $this->input('unit_id'));
    }

    protected function aturanTanggal(): array
    {
        return ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.now()->addYear()->endOfYear()->toDateString()];
    }
}
