<?php

namespace App\Http\Requests\Pemilik;

use App\Models\Kategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
     * Aturan validasi tambah kategori; nama unik per toko (FR-03).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $tokoId = (int) ($this->user()?->toko_id ?? 0);

        return [
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori', 'nama')->where(fn ($query) => $query->where('toko_id', $tokoId)),
            ],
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
            'nama.unique' => 'Nama kategori sudah terdaftar pada toko Anda.',
        ];
    }
}
