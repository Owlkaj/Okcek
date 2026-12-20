<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Database\Factories\TransaksiStokFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiStok extends Model
{
    /** @use HasFactory<TransaksiStokFactory> */
    use HasFactory, MilikToko;

    public const TIPE_MASUK = 'masuk';

    public const TIPE_KELUAR = 'keluar';

    /**
     * Nama tabel basis data untuk entitas transaksi stok.
     */
    protected $table = 'transaksi_stok';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'toko_id',
        'produk_id',
        'user_id',
        'tipe',
        'jumlah',
        'tanggal',
        'catatan',
    ];

    /**
     * Mengisi toko_id dari produk terkait bila pemanggil lama tidak menyertakannya.
     */
    protected static function booted(): void
    {
        static::creating(function (self $transaksi): void {
            if ($transaksi->toko_id === null && $transaksi->produk_id !== null) {
                $transaksi->toko_id = Produk::query()->whereKey($transaksi->produk_id)->value('toko_id');
            }
        });
    }

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'toko_id' => 'integer',
            'produk_id' => 'integer',
            'user_id' => 'integer',
            'jumlah' => 'integer',
            'tanggal' => 'date',
        ];
    }

    /**
     * Produk yang terlibat dalam transaksi ini.
     *
     * @return BelongsTo<Produk, $this>
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    /**
     * Pengguna yang mencatat transaksi ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Jejak audit perubahan atas transaksi ini.
     *
     * @return HasMany<LogTransaksi, $this>
     */
    public function logTransaksi(): HasMany
    {
        return $this->hasMany(LogTransaksi::class, 'transaksi_id');
    }

    /**
     * Menyaring transaksi dalam rentang tanggal inklusif secara portabel untuk PostgreSQL 17 (pakai indeks) & SQLite.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeDalamRentangTanggal(Builder $query, string $mulai, string $selesai): Builder
    {
        if ($query->getConnection()->getDriverName() === 'pgsql') {
            return $query
                ->where('tanggal', '>=', $mulai)
                ->where('tanggal', '<=', $selesai);
        }

        return $query
            ->whereDate('tanggal', '>=', $mulai)
            ->whereDate('tanggal', '<=', $selesai);
    }
}
