<?php

namespace App\Http\Requests\Pemilik;

use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierRequest extends FormRequest
{
    /**
     * Hanya Pemilik Toko yang diizinkan menambah pemasok.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Supplier::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
            'kontak' => is_string($this->input('kontak')) ? trim($this->input('kontak')) : $this->input('kontak'),
        ]);
    }

    /**
     * Aturan validasi tambah pemasok (FR-03).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'kontak' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama pemasok wajib diisi.',
            'nama.max' => 'Nama pemasok maksimal 150 karakter.',
            'kontak.max' => 'Kontak pemasok maksimal 150 karakter.',
        ];
    }
}
