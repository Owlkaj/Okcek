<?php

namespace App\Http\Requests\Pemilik;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreStafRequest extends FormRequest
{
    /**
     * Hanya Pemilik Toko yang diizinkan membuat akun staf baru.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama');
        $email = $this->input('email');
        $normalized = [];

        if (is_string($nama)) {
            $normalized['nama'] = trim($nama);
        }

        if (is_string($email)) {
            $normalized['email'] = mb_strtolower(trim($email));
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Aturan validasi akun staf baru (FR-10).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama staf wajib diisi.',
            'nama.max' => 'Nama staf maksimal 150 karakter.',
            'email.required' => 'Email staf wajib diisi.',
            'email.email' => 'Format alamat email staf tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada sistem.',
            'password.required' => 'Kata sandi awal staf wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok dengan kata sandi yang dimasukkan.',
        ];
    }
}
