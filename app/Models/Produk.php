<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Database\Factories\ProdukFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    /** @use HasFactory<ProdukFactory> */
    use HasFactory, MilikToko;

    /**
     * Nama tabel basis data untuk entitas produk.
     */
    protected $table = 'produk';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'toko_id',
        'nama',
        'satuan',
        'stok_saat_ini',
        'stok_minimum',
        'is_active',
        'kategori_id',
        'supplier_id',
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
            'stok_saat_ini' => 'integer',
            'stok_minimum' => 'integer',
            'is_active' => 'boolean',
            'kategori_id' => 'integer',
            'supplier_id' => 'integer',
        ];
    }

    /**
     * Kategori milik produk ini.
     *
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /**
     * Pemasok utama produk ini.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /**
     * Histori transaksi barang masuk dan keluar produk ini.
     *
     * @return HasMany<TransaksiStok, $this>
     */
    public function transaksiStok(): HasMany
    {
        return $this->hasMany(TransaksiStok::class, 'produk_id');
    }

    /**
     * Catatan audit koreksi dan penghapusan transaksi produk ini.
     *
     * @return HasMany<LogTransaksi, $this>
     */
    public function logTransaksi(): HasMany
    {
        return $this->hasMany(LogTransaksi::class, 'produk_id');
    }

    /**
     * Membatasi query hanya pada produk aktif (belum diarsipkan).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Membatasi query hanya pada produk yang sedang diarsipkan.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeArsip(Builder $query): Builder
    {
        return $query->where('is_active', false);
    }

    /**
     * Menentukan apakah produk berstatus aktif dan tampil di alur operasional.
     */
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Menentukan apakah stok produk berada pada atau di bawah batas minimum.
     */
    public function isDiBawahMinimum(): bool
    {
        return $this->stok_saat_ini <= $this->stok_minimum;
    }
}
