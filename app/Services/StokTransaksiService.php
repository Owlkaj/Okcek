<?php

namespace App\Services;

use App\Exceptions\SaldoStokNegatifException;
use App\Models\LogTransaksi;
use App\Models\Produk;
use App\Models\TransaksiStok;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokTransaksiService
{
    private const MAX_STOK_INT32 = 2147483647;

    /**
     * Mencatat transaksi barang masuk atau keluar secara atomik dengan penguncian baris produk.
     *
     * @return array{
     *     transaksi_id: int,
     *     produk_id: int,
     *     nama_produk: string,
     *     tipe: string,
     *     jumlah: int,
     *     stok_sebelum: int,
     *     stok_saat_ini: int,
     *     tanggal: string
     * }
     *
     * @throws ValidationException
     */
    public function catatTransaksi(
        int $produkId,
        int $userId,
        string $tipe,
        int $jumlah,
        ?string $tanggal = null,
        ?string $catatan = null
    ): array {
        if (! in_array($tipe, [TransaksiStok::TIPE_MASUK, TransaksiStok::TIPE_KELUAR], true)) {
            throw ValidationException::withMessages([
                'tipe' => ['Jenis transaksi harus berupa masuk atau keluar.'],
            ]);
        }

        if ($jumlah <= 0) {
            throw ValidationException::withMessages([
                'jumlah' => ['Jumlah barang harus lebih dari 0.'],
            ]);
        }

        $tanggalTransaksi = $tanggal !== null && trim($tanggal) !== ''
            ? Carbon::parse($tanggal, 'Asia/Jakarta')->toDateString()
            : now('Asia/Jakarta')->toDateString();

        $catatanBersih = $catatan !== null && trim($catatan) !== ''
            ? trim($catatan)
            : null;

        return DB::transaction(function () use (
            $produkId,
            $userId,
            $tipe,
            $jumlah,
            $tanggalTransaksi,
            $catatanBersih
        ): array {
            $produk = Produk::query()->whereKey($produkId)->lockForUpdate()->firstOrFail();
            $stokSebelum = (int) $produk->stok_saat_ini;

            if ($tipe === TransaksiStok::TIPE_KELUAR && $jumlah > $stokSebelum) {
                throw ValidationException::withMessages([
                    'jumlah' => ["Stok tidak mencukupi. Saldo saat ini {$stokSebelum} {$produk->satuan}."],
                ]);
            }

            $stokSesudah = $tipe === TransaksiStok::TIPE_MASUK
                ? $stokSebelum + $jumlah
                : $stokSebelum - $jumlah;

            if ($stokSesudah > self::MAX_STOK_INT32) {
                throw ValidationException::withMessages([
                    'jumlah' => ['Penambahan stok melebihi batas maksimal saldo produk.'],
                ]);
            }

            $transaksi = TransaksiStok::query()->create([
                'produk_id' => $produk->id,
                'user_id' => $userId,
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'tanggal' => $tanggalTransaksi,
                'catatan' => $catatanBersih,
            ]);

            $produk->update([
                'stok_saat_ini' => $stokSesudah,
            ]);

            return [
                'transaksi_id' => (int) $transaksi->id,
                'produk_id' => (int) $produk->id,
                'nama_produk' => $produk->nama,
                'tipe' => $transaksi->tipe,
                'jumlah' => (int) $transaksi->jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_saat_ini' => $stokSesudah,
                'tanggal' => $tanggalTransaksi,
            ];
        });
    }

    /**
     * Mengoreksi jumlah dan catatan transaksi lama secara atomik serta merekam log audit (FR-11).
     *
     * @return array{
     *     transaksi_id: int,
     *     produk_id: int,
     *     nama_produk: string,
     *     tipe: string,
     *     jumlah: int,
     *     catatan: ?string,
     *     stok_sebelum: int,
     *     stok_saat_ini: int,
     *     log_id: int
     * }
     *
     * @throws SaldoStokNegatifException
     * @throws ValidationException
     */
    public function koreksiTransaksi(
        TransaksiStok $transaksi,
        int $userId,
        int $jumlahBaru,
        ?string $catatanBaru,
        string $alasan
    ): array {
        if ($jumlahBaru <= 0) {
            throw ValidationException::withMessages([
                'jumlah' => ['Jumlah barang harus lebih dari 0.'],
            ]);
        }

        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw ValidationException::withMessages([
                'alasan' => ['Alasan koreksi wajib diisi untuk catatan audit.'],
            ]);
        }

        $catatanBersih = $catatanBaru !== null && trim($catatanBaru) !== ''
            ? trim($catatanBaru)
            : null;

        return DB::transaction(function () use (
            $transaksi,
            $userId,
            $jumlahBaru,
            $catatanBersih,
            $alasanBersih
        ): array {
            $produk = Produk::query()->whereKey($transaksi->produk_id)->lockForUpdate()->firstOrFail();
            $transaksiTerkunci = TransaksiStok::query()->whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

            $stokSebelum = (int) $produk->stok_saat_ini;
            $jumlahLama = (int) $transaksiTerkunci->jumlah;

            $selisihSaldo = $transaksiTerkunci->tipe === TransaksiStok::TIPE_MASUK
                ? ($jumlahBaru - $jumlahLama)
                : ($jumlahLama - $jumlahBaru);

            $stokSesudah = $stokSebelum + $selisihSaldo;

            if ($stokSesudah < 0) {
                throw new SaldoStokNegatifException;
            }

            if ($stokSesudah > self::MAX_STOK_INT32) {
                throw ValidationException::withMessages([
                    'jumlah' => ['Perubahan stok melebihi batas maksimal saldo produk.'],
                ]);
            }

            $dataSebelum = $this->buildSnapshot($transaksiTerkunci, $stokSebelum);

            $transaksiTerkunci->update([
                'jumlah' => $jumlahBaru,
                'catatan' => $catatanBersih,
            ]);

            $produk->update([
                'stok_saat_ini' => $stokSesudah,
            ]);

            $dataSesudah = $this->buildSnapshot($transaksiTerkunci->fresh(), $stokSesudah);

            $log = LogTransaksi::query()->create([
                'transaksi_id' => $transaksiTerkunci->id,
                'produk_id' => $produk->id,
                'user_id' => $userId,
                'aksi' => LogTransaksi::AKSI_KOREKSI,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => $dataSesudah,
                'alasan' => $alasanBersih,
                'created_at' => now('Asia/Jakarta'),
            ]);

            return [
                'transaksi_id' => (int) $transaksiTerkunci->id,
                'produk_id' => (int) $produk->id,
                'nama_produk' => $produk->nama,
                'tipe' => $transaksiTerkunci->tipe,
                'jumlah' => $jumlahBaru,
                'catatan' => $catatanBersih,
                'stok_sebelum' => $stokSebelum,
                'stok_saat_ini' => $stokSesudah,
                'log_id' => (int) $log->id,
            ];
        });
    }

    /**
     * Menghapus transaksi lama secara atomik, menjaga transaksi_id = null di log, serta merekam log audit (FR-11).
     *
     * @return array{
     *     transaksi_id: int,
     *     produk_id: int,
     *     nama_produk: string,
     *     stok_sebelum: int,
     *     stok_saat_ini: int,
     *     log_id: int
     * }
     *
     * @throws SaldoStokNegatifException
     * @throws ValidationException
     */
    public function hapusTransaksi(
        TransaksiStok $transaksi,
        int $userId,
        string $alasan
    ): array {
        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw ValidationException::withMessages([
                'alasan' => ['Alasan penghapusan transaksi wajib diisi untuk catatan audit.'],
            ]);
        }

        return DB::transaction(function () use ($transaksi, $userId, $alasanBersih): array {
            $produk = Produk::query()->whereKey($transaksi->produk_id)->lockForUpdate()->firstOrFail();
            $transaksiTerkunci = TransaksiStok::query()->whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

            $stokSebelum = (int) $produk->stok_saat_ini;
            $jumlahLama = (int) $transaksiTerkunci->jumlah;

            $stokSesudah = $transaksiTerkunci->tipe === TransaksiStok::TIPE_MASUK
                ? ($stokSebelum - $jumlahLama)
                : ($stokSebelum + $jumlahLama);

            if ($stokSesudah < 0) {
                throw new SaldoStokNegatifException;
            }

            if ($stokSesudah > self::MAX_STOK_INT32) {
                throw ValidationException::withMessages([
                    'transaksi' => ['Penghapusan transaksi melebihi batas maksimal saldo produk.'],
                ]);
            }

            $transaksiId = (int) $transaksiTerkunci->id;
            $dataSebelum = $this->buildSnapshot($transaksiTerkunci, $stokSebelum);

            // Samakan perilaku nullOnDelete antara PostgreSQL 17 dan SQLite sebelum baris transaksi dihapus.
            LogTransaksi::query()
                ->where('transaksi_id', $transaksiId)
                ->update(['transaksi_id' => null]);

            $transaksiTerkunci->delete();

            $produk->update([
                'stok_saat_ini' => $stokSesudah,
            ]);

            $log = LogTransaksi::query()->create([
                'transaksi_id' => null,
                'produk_id' => $produk->id,
                'user_id' => $userId,
                'aksi' => LogTransaksi::AKSI_HAPUS,
                'data_sebelum' => $dataSebelum,
                'data_sesudah' => null,
                'alasan' => $alasanBersih,
                'created_at' => now('Asia/Jakarta'),
            ]);

            return [
                'transaksi_id' => $transaksiId,
                'produk_id' => (int) $produk->id,
                'nama_produk' => $produk->nama,
                'stok_sebelum' => $stokSebelum,
                'stok_saat_ini' => $stokSesudah,
                'log_id' => (int) $log->id,
            ];
        });
    }

    /**
     * Membentuk snapshot data transaksi dan saldo produk untuk kolom JSONB audit.
     *
     * @return array{
     *     id: int,
     *     produk_id: int,
     *     tipe: string,
     *     jumlah: int,
     *     tanggal: ?string,
     *     catatan: ?string,
     *     stok_produk: int
     * }
     */
    private function buildSnapshot(TransaksiStok $transaksi, int $stokProduk): array
    {
        return [
            'id' => (int) $transaksi->id,
            'produk_id' => (int) $transaksi->produk_id,
            'tipe' => $transaksi->tipe,
            'jumlah' => (int) $transaksi->jumlah,
            'tanggal' => $transaksi->tanggal?->toDateString(),
            'catatan' => $transaksi->catatan,
            'stok_produk' => $stokProduk,
        ];
    }
}
