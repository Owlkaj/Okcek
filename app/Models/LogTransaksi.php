<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogTransaksi extends Model
{
    use MilikToko;

    public const AKSI_KOREKSI = 'koreksi';

    public const AKSI_HAPUS = 'hapus';

    /**
     * Tabel log_transaksi hanya memiliki kolom created_at tanpa updated_at.
     */
    public const UPDATED_AT = null;

    /**
     * Nama tabel basis data untuk entitas log audit transaksi.
     */
    protected $table = 'log_transaksi';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'toko_id',
        'transaksi_id',
        'produk_id',
        'user_id',
        'aksi',
        'data_sebelum',
        'data_sesudah',
        'alasan',
        'created_at',
    ];

    /**
     * Mengisi toko_id dari produk terkait bila pemanggil lama tidak menyertakannya.
     */
    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            if ($log->toko_id === null && $log->produk_id !== null) {
                $log->toko_id = Produk::query()->whereKey($log->produk_id)->value('toko_id');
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
            'transaksi_id' => 'integer',
            'produk_id' => 'integer',
            'user_id' => 'integer',
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Transaksi terkait (nullable apabila transaksi asal sudah dihapus).
     *
     * @return BelongsTo<TransaksiStok, $this>
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiStok::class, 'transaksi_id');
    }

    /**
     * Produk yang terdampak koreksi atau penghapusan.
     *
     * @return BelongsTo<Produk, $this>
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    /**
     * Pemilik toko yang melakukan koreksi atau penghapusan.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
