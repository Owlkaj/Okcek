<?php

namespace App\Http\Requests;

use App\Models\TransaksiStok;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransaksiStokRequest extends FormRequest
{
    /**
     * Pemilik Toko dan Staf Gudang dapat mencatat transaksi barang masuk atau keluar.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', TransaksiStok::class);
    }

    /**
     * Menormalisasi input string opsional sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        $catatan = $this->input('catatan');
        if (is_string($catatan)) {
            $trimmedCatatan = trim($catatan);
            $normalized['catatan'] = $trimmedCatatan === '' ? null : $trimmedCatatan;
        }

        $tanggal = $this->input('tanggal');
        if (is_string($tanggal)) {
            $trimmedTanggal = trim($tanggal);
            $normalized['tanggal'] = $trimmedTanggal === '' ? null : $trimmedTanggal;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Aturan validasi pencatatan barang masuk dan keluar (FR-04, FR-05).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $tokoId = (int) ($this->user()?->toko_id ?? 0);

        return [
            'produk_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('produk', 'id')->where(fn ($query) => $query->where('toko_id', $tokoId)),
            ],
            'tipe' => ['required', 'string', Rule::in([TransaksiStok::TIPE_MASUK, TransaksiStok::TIPE_KELUAR])],
            'jumlah' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'tanggal' => ['nullable', 'string', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia yang ramah pengguna.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'produk_id.required' => 'Produk wajib dipilih.',
            'produk_id.integer' => 'Produk yang dipilih tidak valid.',
            'produk_id.min' => 'Produk yang dipilih tidak valid.',
            'produk_id.exists' => 'Produk yang dipilih tidak ditemukan pada toko Anda.',
            'tipe.required' => 'Jenis transaksi wajib dipilih.',
            'tipe.string' => 'Jenis transaksi harus berupa masuk atau keluar.',
            'tipe.in' => 'Jenis transaksi harus berupa masuk atau keluar.',
            'jumlah.required' => 'Jumlah barang wajib diisi.',
            'jumlah.integer' => 'Jumlah barang harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah barang harus lebih dari 0.',
            'jumlah.max' => 'Jumlah barang melebihi batas maksimal yang diizinkan.',
            'tanggal.string' => 'Format tanggal transaksi tidak valid.',
            'tanggal.date' => 'Format tanggal transaksi tidak valid.',
            'catatan.string' => 'Catatan transaksi harus berupa teks.',
            'catatan.max' => 'Catatan transaksi maksimal 500 karakter.',
        ];
    }
}
