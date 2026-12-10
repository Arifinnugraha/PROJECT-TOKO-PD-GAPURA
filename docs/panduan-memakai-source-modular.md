# Panduan Memakai Source Code Modular PD GAPURA

## Sebelum mengganti folder proyek lama

1. Jangan hapus folder proyek lama terlebih dahulu.
2. Pastikan file `config/database.local.php` pada proyek lama masih tersimpan pribadi. File ini berisi password Supabase dan memang tidak disertakan dalam ZIP.
3. Download ZIP modular dan ekstrak ke folder baru, misalnya `pd-gapura-modular`.
4. Buka folder hasil ekstrak di Visual Studio Code.
5. Salin file `config/database.local.php` dari proyek lama ke folder `config/` pada proyek modular. Jangan mengirim file ini melalui chat atau memasukkannya ke GitHub.
6. Jangan jalankan ulang `database/schema.sql` hanya karena source code dipisah. Struktur dan nama tabel database tidak berubah pada refactor ini, sehingga project Supabase yang sudah digunakan tetap dipakai.

## Menjalankan versi modular

Buka terminal VS Code di root proyek modular (folder yang berisi `api.php`, `app/`, `config/`, `database/`, dan `public/`), lalu jalankan:

```powershell
php -v
php -m | findstr /I "pdo_pgsql"
php -S 127.0.0.1:8000 -t public
```

Buka `http://127.0.0.1:8000/`. Login menggunakan akun demo yang sudah ada pada database Supabase. Jika akun/password sudah diubah oleh kelompok, gunakan kredensial terbaru.

## Pemeriksaan setelah pemisahan

Uji secara berurutan:

1. Login dan logout.
2. Dashboard dan side drawer.
3. Daftar barang, pencarian, tambah/edit/nonaktifkan barang.
4. Data supplier.
5. Penerimaan barang dan perubahan stok.
6. Transaksi, pembayaran, dan nota.
7. Laporan, permintaan akses, dan log aktivitas.

Lakukan satu transaksi uji kecil dan periksa tabel `transaksi`, `detail_transaksi`, `pembayaran`, serta stok pada `barang` di Supabase. Hindari transaksi uji bernilai besar karena data akan benar-benar tersimpan di database bersama.

## Yang berubah dan yang tidak berubah

- Backend dipisah dari satu `api.php` panjang menjadi dispatcher `api.php` dan handler di `app/modules/`.
- JavaScript dipisah dari satu `app.js` besar menjadi shared helper, modul fitur, event handler, dan entry point.
- Endpoint API, HTTP method, bentuk payload, struktur response, tabel database, CSS, dan tampilan tidak sengaja diubah dalam refactor ini.
- SQL schema tidak berubah. Tidak perlu membuat project Supabase baru atau mengimpor ulang schema.

## Jika muncul error

- `Koneksi Supabase gagal`: pastikan `config/database.local.php` tersalin, host/user/password benar, dan `pdo_pgsql` aktif pada PHP yang menjalankan server.
- `404 Endpoint API`: periksa route pada frontend dan peta route di root `api.php`.
- `Failed to load resource` untuk JavaScript: periksa urutan dan nama script pada `public/index.php`.
- Fungsi UI tidak dikenal: pastikan semua file script `defer` di `public/index.php` dipertahankan urutannya.
