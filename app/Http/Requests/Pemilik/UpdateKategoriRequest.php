<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKategoriRequest extends FormRequest
{
    /**
     * Hanya Pemilik Toko pemilik kategori tersebut yang diizinkan mengubahnya.
     */
    public function authorize(): bool
    {
        $kategori = $this->route('kategori');

        return $kategori !== null && (bool) $this->user()?->can('update', $kategori);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
        ]);
    }

    /**
     * Aturan validasi ubah kategori dengan pengecualian ID saat ini dan cakupan per toko (FR-03).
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
                Rule::unique('kategori', 'nama')
                    ->where(fn ($query) => $query->where('toko_id', $tokoId))
                    ->ignore($this->route('kategori')),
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
