<?php

namespace App\Http\Requests\Pemilik;

use App\Http\Requests\Pemilik\Concerns\HasProdukValidation;
use App\Models\Produk;
use Illuminate\Foundation\Http\FormRequest;

class StoreProdukRequest extends FormRequest
{
    use HasProdukValidation;

    /**
     * Hanya Pemilik Toko yang diizinkan membuat produk baru.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Produk::class);
    }

    /**
     * Aturan validasi pembuatan produk baru (FR-02).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return array_merge($this->baseProdukRules(), [
            'stok_awal' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ]);
    }
}
