<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, MilikToko, Notifiable;

    public const ROLE_PEMILIK = 'pemilik';

    public const ROLE_STAF = 'staf';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'toko_id',
        'nama',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'toko_id' => 'integer',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Daftar transaksi stok yang dicatat oleh pengguna.
     *
     * @return HasMany<TransaksiStok, $this>
     */
    public function transaksiStok(): HasMany
    {
        return $this->hasMany(TransaksiStok::class, 'user_id');
    }

    /**
     * Daftar log audit koreksi/penghapusan transaksi oleh pemilik.
     *
     * @return HasMany<LogTransaksi, $this>
     */
    public function logTransaksi(): HasMany
    {
        return $this->hasMany(LogTransaksi::class, 'user_id');
    }

    /**
     * Memeriksa apakah akun berperan sebagai Pemilik Toko.
     */
    public function isPemilik(): bool
    {
        return $this->role === self::ROLE_PEMILIK;
    }

    /**
     * Memeriksa apakah akun berperan sebagai Staf Gudang.
     */
    public function isStaf(): bool
    {
        return $this->role === self::ROLE_STAF;
    }

    /**
     * Memeriksa apakah akun sedang aktif dan diizinkan masuk.
     */
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Nama toko aktif yang terikat pada akun ini.
     */
    public function namaToko(): ?string
    {
        return $this->toko?->nama;
    }
}
