# Okcek — Aplikasi Inventaris UMKM dengan Prediksi Stok Habis 30 Hari

**Okcek** adalah aplikasi web manajemen stok untuk toko UMKM yang mengubah pencatatan manual menjadi alur kerja digital terstruktur dengan peringatan proaktif sebelum barang habis. Proyek ini dikembangkan menggunakan **Laravel 12 (arsitektur MVC)**, **Blade + Tailwind CSS + Vite**, dan **Supabase (PostgreSQL)** serta dilengkapi cadangan **SQLite lokal** untuk keperluan demonstrasi luring.

> **Konteks Akademik:** Project Akhir Mata Kuliah Pemrograman Berbasis Kerangka Kerja (PBKK), Program Studi Informatika, Fakultas Teknik, Universitas Bengkulu.

---

## Fitur Utama (FR-01 s.d. FR-11 & Prediksi 30 Hari)

| Kode | Fitur | Peran | Ringkasan Kemampuan |
| :--- | :--- | :--- | :--- |
| **FR-01** | Login & Logout | Pemilik & Staf | Autentikasi berbasis sesi Laravel, hash kata sandi (`bcrypt`), normalisasi email huruf kecil, dan blokir akun nonaktif (`is_active = false`). |
| **FR-02** | Kelola Produk | Pemilik | Tambah, ubah, dan hapus produk (nama, satuan, kategori, pemasok, stok minimum, serta `stok_awal` atomik ke ledger). |
| **FR-03** | Kelola Kategori & Pemasok | Pemilik | CRUD kategori dan pemasok dengan proteksi `restrictOnDelete` agar kategori/pemasok yang masih dipakai produk tidak terhapus. |
| **FR-04** | Catat Barang Masuk | Pemilik & Staf | Menambah saldo `stok_saat_ini` dalam transaksi database atomik (`DB::transaction` + `lockForUpdate`), menolak `jumlah <= 0`. |
| **FR-05** | Catat Barang Keluar | Pemilik & Staf | Mengurangi saldo dalam maksimal 3 langkah lewat Drawer Catat Cepat, menolak `jumlah > stok_saat_ini`, serta menyediakan pilihan cepat kolom `catatan` (penjualan maupun non-penjualan). |
| **FR-06** | Riwayat Transaksi | Pemilik & Staf | Menampilkan mutasi barang masuk/keluar per produk terurut terbaru di atas lengkap dengan nama pencatat (termasuk staf nonaktif) dan pencocokan saldo terhadap ledger. |
| **FR-07** | Peringatan Stok Minimum | Pemilik | Menandai otomatis seluruh produk dengan kondisi `stok_saat_ini <= stok_minimum` di Dasbor Pemilik. |
| **FR-08** | Prediksi Stok Habis 30 Hari | Pemilik | Menghitung estimasi sisa hari habis berbasis rata-rata keluar 30 hari terakhir beserta 4 kasus batas (`data belum cukup`, riwayat `< 30 hari`, `tak terbatas` untuk pemakaian nol, dan deteksi lonjakan *outlier*). |
| **FR-09** | Daftar Belanja per Pemasok | Pemilik | Mengelompokkan produk yang perlu dibeli dalam rentang `N` hari ke depan (bawaan `N = 7`, dapat diatur `1..90` hari) per pemasok lengkap dengan saran jumlah beli dan mode cetak. |
| **FR-10** | Kelola Akun Staf | Pemilik | Membuat akun staf baru dan mengaktifkan/menonaktifkan akun staf beserta pembersihan sesi aktif tanpa menghapus jejak riwayat pencatatan. |
| **FR-11** | Koreksi & Hapus Transaksi + Audit | Pemilik | Mengoreksi jumlah/catatan atau membatalkan transaksi lama secara atomik (tetap ditolak jika menghasilkan saldo negatif) dan merekam snapshot sebelum-sesudah ke `log_transaksi`. |

---

## Arsitektur MVC & 6 Entitas Basis Data

```mermaid
flowchart LR
    U["Pengguna (Pemilik / Staf Gudang)"] --> V["View (Blade + Tailwind CSS + Vite)"]
    V -->|"HTTP Request + CSRF"| MW["Middleware (Auth, ActiveUser, RoleGuard 403)"]
    MW --> C["Controller + FormRequest + Policy"]
    C --> S1["StokTransaksiService (DB::transaction + lockForUpdate)"]
    C --> S2["PrediksiStokService (30 Hari + 4 Kasus Batas)"]
    S1 --> M["Model Eloquent (6 Entitas)"]
    S2 --> M
    M -->|"Driver pgsql (SSL require)"| DB[("Supabase PostgreSQL")]
    M -.->|"Opsi Cadangan Offline"| FB[("SQLite Lokal")]
```

**6 Entitas Utama:**
1. `users` — akun `pemilik` dan `staf` beserta status `is_active`.
2. `kategori` — pengelompokan produk (`restrictOnDelete`).
3. `supplier` — data pemasok (`nama`, `kontak`, `restrictOnDelete`).
4. `produk` — master barang, `stok_saat_ini` (`>= 0`), dan `stok_minimum` (`>= 0`).
5. `transaksi_stok` — ledger setiap transaksi `masuk` / `keluar`, `jumlah` (`> 0`), `tanggal`, `user_id`, dan `catatan`.
6. `log_transaksi` — jejak audit permanen `koreksi` dan `hapus` (`data_sebelum`, `data_sesudah`, `alasan`, `transaksi_id` `nullOnDelete`).

---

## Prasyarat Sistem

- **PHP** `^8.2` (teruji pada PHP `8.2.12`) dengan ekstensi `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `json`
- **Composer** `^2.x`
- **Node.js** `>= 20` & **npm** (untuk membangun aset Tailwind CSS, Fontsource Poppins luring, GSAP, Lenis, dan Motion)
- **Git**

---

## Langkah Instalasi Lokal dari Nol

### 1. Klon Repositori & Pasang Dependensi

```powershell
git clone https://github.com/Owlkaj/Okcek.git okcek
cd okcek
composer install --no-interaction --prefer-dist
npm install
npm run build
```

### 2. Pilih Mode Basis Data

#### Mode A — Basis Data Utama: Supabase PostgreSQL (`.env.example`)

1. Salin template konfigurasi utama dan buat kunci aplikasi:
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```
2. Buka berkas `.env` dan isi detail koneksi Supabase Anda (`DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE=postgres`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`).
   - Jika jaringan Wi-Fi/kampus hanya mendukung IPv4, gunakan **Session Pooler** Supabase (`aws-0-<region>.pooler.supabase.com` dengan username `postgres.<project-ref>`).
   - Untuk mode demonstrasi atau sidang, biarkan `APP_DEBUG=false` agar tidak pernah menampilkan *stack trace* atau detail SQL.
3. Jalankan migrasi dan pengisian data demo sintetis (khusus basis data kosong):
   ```powershell
   php artisan migrate --force
   php artisan db:seed --class=OkcekDemoSeeder --force
   ```
   > **Peringatan:** Jangan menjalankan `php artisan migrate:fresh` pada database Supabase bersama apabila sudah berisi data kerja tim.
4. Jalankan server lokal:
   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

#### Mode B — Cadangan SQLite Lokal / Demo Kampus Offline

**Opsi 1 — Skrip Otomatis Satu Perintah (Disarankan saat demo, tanpa mengubah `.env` Supabase):**

```powershell
.\scripts\demo-sqlite.ps1
```

Skrip ini otomatis membuat basis data sementara di `storage/app/demo-lokal.sqlite` menggunakan override environment proses (`APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=sqlite`, `SESSION_DRIVER=file`, `APP_TIMEZONE=Asia/Jakarta`), menjalankan migrasi, mengisi `OkcekDemoSeeder`, memastikan hasil build Vite siap, dan menyalakan server di `http://127.0.0.1:8000`. Gunakan flag `-Fresh` bila ingin mengatur ulang database demo SQLite dari nol.

**Opsi 2 — Konfigurasi Manual dari `.env.sqlite.example`:**

```powershell
Copy-Item .env.sqlite.example .env
php artisan key:generate
New-Item -ItemType File -Path database\database.sqlite -Force | Out-Null
php artisan migrate:fresh --seed --force
php artisan serve --host=127.0.0.1 --port=8000
```

---

## Akun Demo Sintetis (`DatabaseSeeder` / `OkcekDemoSeeder`)

Seluruh data contoh bersifat **sintetis** (10 produk, 4 kategori, 3 pemasok, histori 30 hari, 4 kasus batas prediksi + 1 outlier, serta contoh log audit koreksi & hapus):

| Peran | Email | Kata Sandi | Status | Halaman Awal |
| :--- | :--- | :--- | :--- | :--- |
| **Pemilik Toko** | `pemilik.demo@okcek.local` | `password123` | Aktif | `/pemilik/dasbor` |
| **Staf Gudang** | `staf.demo@okcek.local` | `password123` | Aktif | `/stok` |
| **Staf Nonaktif** *(uji tolak login & histori lama)* | `dina.demo@okcek.local` | `password123` | Nonaktif (`is_active = false`) | Ditolak di `/login` |

---

## Menjalankan Pengujian Otomatis & Pemeriksaan Kode

Seluruh pengujian otomatis dijalankan di `sqlite::memory:` sesuai `phpunit.xml` sehingga **aman dan tidak pernah menyentuh database Supabase live**:

```powershell
# Jalankan seluruh test suite (Unit + Feature, termasuk audit RBAC 403 & keamanan)
php artisan test

# Periksa format kode PHP (Laravel Pint)
php vendor/bin/pint --test
```

---

## Catatan Keamanan

- Berkas `.env`, `.env.*` (kecuali `.env.example` dan `.env.sqlite.example`), `*.sqlite*`, `/docs`, `/vendor`, `/node_modules`, dan `/public/build` dikecualikan di `.gitignore`.
- Jangan pernah menuliskan kata sandi atau kunci basis data langsung di kode sumber maupun commit Git.
- Rute `/preview/*` otomatis nonaktif (`404`) saat `APP_ENV` bernilai non-local (misalnya `production`), dan `APP_DEBUG=false` menjaga agar respons `403`, `404`, `422`, serta `500` tidak pernah membocorkan *stack trace* maupun detail query SQL.
