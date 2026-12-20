<?php

namespace App\Http\Requests\Pemilik;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStafPasswordRequest extends FormRequest
{
    /**
     * Hanya Pemilik Toko pemilik akun staf tersebut yang diizinkan mengubah kata sandinya.
     */
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            && (bool) $this->user()?->can('updatePassword', $target);
    }

    /**
     * Aturan validasi pembaruan kata sandi akun staf (FR-10).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Kata sandi baru staf wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok dengan kata sandi yang dimasukkan.',
        ];
    }
}
