<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransaksiRequest extends FormRequest
{
    /**
     * Hanya Pemilik Toko yang diizinkan mengoreksi transaksi lama (FR-11).
     */
    public function authorize(): bool
    {
        $transaksi = $this->route('transaksi');

        return $transaksi !== null && (bool) $this->user()?->can('update', $transaksi);
    }

    /**
     * Membersihkan spasi tepi pada catatan dan alasan koreksi sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        $catatan = $this->input('catatan');
        if (is_string($catatan)) {
            $trimmedCatatan = trim($catatan);
            $normalized['catatan'] = $trimmedCatatan === '' ? null : $trimmedCatatan;
        }

        $alasan = $this->input('alasan');
        if (is_string($alasan)) {
            $normalized['alasan'] = trim($alasan);
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Aturan validasi koreksi transaksi stok (FR-11).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'alasan' => ['required', 'string', 'max:500'],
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
            'jumlah.required' => 'Jumlah barang wajib diisi.',
            'jumlah.integer' => 'Jumlah barang harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah barang harus lebih dari 0.',
            'jumlah.max' => 'Jumlah barang melebihi batas maksimal yang diizinkan.',
            'catatan.string' => 'Catatan transaksi harus berupa teks.',
            'catatan.max' => 'Catatan transaksi maksimal 500 karakter.',
            'alasan.required' => 'Alasan koreksi wajib diisi untuk catatan audit.',
            'alasan.string' => 'Alasan koreksi harus berupa teks.',
            'alasan.max' => 'Alasan koreksi maksimal 500 karakter.',
        ];
    }
}
