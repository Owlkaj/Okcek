<?php

namespace App\Models\Concerns;

use App\Models\Toko;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Perilaku bersama untuk seluruh entitas yang datanya terisolasi per toko.
 */
trait MilikToko
{
    /**
     * Toko pemilik baris data ini.
     *
     * @return BelongsTo<Toko, $this>
     */
    public function toko(): BelongsTo
    {
        return $this->belongsTo(Toko::class, 'toko_id');
    }

    /**
     * Membatasi query hanya pada data milik satu toko tertentu.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeUntukToko(Builder $query, int $tokoId): Builder
    {
        return $query->where($this->getTable().'.toko_id', $tokoId);
    }
}
