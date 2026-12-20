<?php

namespace App\Models;

use Database\Factories\TokoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Toko extends Model
{
    /** @use HasFactory<TokoFactory> */
    use HasFactory;

    /**
     * Nama tabel basis data untuk entitas toko.
     */
    protected $table = 'toko';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
    ];

    /**
     * Akun Pemilik Toko dan Staf Gudang yang terdaftar pada toko ini.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'toko_id');
    }

    /**
     * Daftar kategori milik toko ini.
     *
     * @return HasMany<Kategori, $this>
     */
    public function kategori(): HasMany
    {
        return $this->hasMany(Kategori::class, 'toko_id');
    }

    /**
     * Daftar pemasok milik toko ini.
     *
     * @return HasMany<Supplier, $this>
     */
    public function supplier(): HasMany
    {
        return $this->hasMany(Supplier::class, 'toko_id');
    }

    /**
     * Daftar produk milik toko ini.
     *
     * @return HasMany<Produk, $this>
     */
    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'toko_id');
    }

    /**
     * Daftar transaksi stok milik toko ini.
     *
     * @return HasMany<TransaksiStok, $this>
     */
    public function transaksiStok(): HasMany
    {
        return $this->hasMany(TransaksiStok::class, 'toko_id');
    }

    /**
     * Daftar log audit koreksi/penghapusan milik toko ini.
     *
     * @return HasMany<LogTransaksi, $this>
     */
    public function logTransaksi(): HasMany
    {
        return $this->hasMany(LogTransaksi::class, 'toko_id');
    }
}
