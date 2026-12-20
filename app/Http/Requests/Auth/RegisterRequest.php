<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Menentukan apakah tamu diizinkan mengirim permintaan pendaftaran akun baru.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Menormalisasi nama dan email agar konsisten serta case-insensitive di PostgreSQL 17.
     */
    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama');
        $email = $this->input('email');
        $namaToko = $this->input('nama_toko');
        $normalized = [];

        if (is_string($nama)) {
            $normalized['nama'] = trim($nama);
        }

        if (is_string($email)) {
            $normalized['email'] = mb_strtolower(trim($email));
        }

        if (is_string($namaToko)) {
            $normalized['nama_toko'] = trim($namaToko);
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Aturan validasi pendaftaran akun Pemilik Toko baru.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'nama_toko' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia yang ramah.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.string' => 'Nama lengkap harus berupa teks.',
            'nama.max' => 'Nama lengkap maksimal 120 karakter.',
            'nama_toko.string' => 'Nama toko harus berupa teks.',
            'nama_toko.max' => 'Nama toko maksimal 120 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.string' => 'Email harus berupa teks.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.unique' => 'Email tersebut sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.max' => 'Kata sandi maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
