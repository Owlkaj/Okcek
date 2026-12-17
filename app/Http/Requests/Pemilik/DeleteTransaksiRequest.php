<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;

class DeleteTransaksiRequest extends FormRequest
{
    /**
     * Hanya Pemilik Toko yang diizinkan menghapus transaksi lama (FR-11).
     */
    public function authorize(): bool
    {
        $transaksi = $this->route('transaksi');

        return $transaksi !== null && (bool) $this->user()?->can('delete', $transaksi);
    }

    /**
     * Membersihkan spasi tepi pada alasan penghapusan sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $alasan = $this->input('alasan');

        if (is_string($alasan)) {
            $this->merge([
                'alasan' => trim($alasan),
            ]);
        }
    }

    /**
     * Aturan validasi penghapusan transaksi stok (FR-11).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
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
            'alasan.required' => 'Alasan penghapusan transaksi wajib diisi untuk catatan audit.',
            'alasan.string' => 'Alasan penghapusan harus berupa teks.',
            'alasan.max' => 'Alasan penghapusan maksimal 500 karakter.',
        ];
    }
}
