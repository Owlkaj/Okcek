<?php

namespace App\Http\Requests\Pemilik;

use App\Http\Requests\Pemilik\Concerns\HasProdukValidation;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProdukRequest extends FormRequest
{
    use HasProdukValidation;

    /**
     * Hanya Pemilik Toko yang diizinkan memperbarui data produk.
     */
    public function authorize(): bool
    {
        $produk = $this->route('produk');

        return $produk !== null && (bool) $this->user()?->can('update', $produk);
    }

    /**
     * Aturan validasi pembaruan metadata produk (FR-02).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return $this->baseProdukRules();
    }
}
