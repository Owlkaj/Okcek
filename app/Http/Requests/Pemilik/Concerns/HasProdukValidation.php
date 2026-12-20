<?php

namespace App\Http\Requests\Pemilik\Concerns;

use Illuminate\Validation\Rule;

trait HasProdukValidation
{
    /**
     * Membersihkan spasi berlebih pada isian teks produk sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
            'satuan' => is_string($this->input('satuan')) ? trim($this->input('satuan')) : $this->input('satuan'),
        ]);
    }

    /**
     * Aturan dasar atribut produk bersama untuk tambah dan ubah data.
     *
     * Kategori dan pemasok wajib berasal dari toko yang sama dengan pengguna,
     * sehingga produk tidak bisa disusun dari master data toko lain.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function baseProdukRules(): array
    {
        $tokoId = (int) ($this->user()?->toko_id ?? 0);

        return [
            'nama' => ['required', 'string', 'max:150'],
            'satuan' => ['required', 'string', 'max:50'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'kategori_id' => [
                'required',
                'integer',
                Rule::exists('kategori', 'id')->where(fn ($query) => $query->where('toko_id', $tokoId)),
            ],
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('supplier', 'id')->where(fn ($query) => $query->where('toko_id', $tokoId)),
            ],
        ];
    }

    /**
     * Pesan validasi produk berbahasa Indonesia yang ramah pengguna.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama produk wajib diisi.',
            'nama.max' => 'Nama produk maksimal 150 karakter.',
            'satuan.required' => 'Satuan produk wajib diisi.',
            'satuan.max' => 'Satuan produk maksimal 50 karakter.',
            'stok_minimum.required' => 'Batas stok minimum wajib diisi.',
            'stok_minimum.integer' => 'Batas stok minimum harus berupa bilangan bulat.',
            'stok_minimum.min' => 'Batas stok minimum tidak boleh bernilai negatif.',
            'stok_minimum.max' => 'Batas stok minimum melebihi batas maksimal yang diizinkan.',
            'kategori_id.required' => 'Kategori produk wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan pada toko Anda.',
            'supplier_id.required' => 'Pemasok produk wajib dipilih.',
            'supplier_id.exists' => 'Pemasok yang dipilih tidak ditemukan pada toko Anda.',
            'stok_awal.integer' => 'Stok awal harus berupa bilangan bulat.',
            'stok_awal.min' => 'Stok awal tidak boleh bernilai negatif.',
            'stok_awal.max' => 'Stok awal melebihi batas maksimal yang diizinkan.',
        ];
    }
}
