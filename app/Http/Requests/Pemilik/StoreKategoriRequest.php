<?php

namespace App\Http\Requests\Pemilik;

use App\Models\Kategori;
use Illuminate\Foundation\Http\FormRequest;

class StoreKategoriRequest extends FormRequest
{
    /**
     * Hanya Pemilik Toko yang diizinkan menambah kategori.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Kategori::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
        ]);
    }

    /**
     * Aturan validasi tambah kategori (FR-03).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', 'unique:kategori,nama'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max' => 'Nama kategori maksimal 100 karakter.',
            'nama.unique' => 'Nama kategori sudah terdaftar.',
        ];
    }
}
