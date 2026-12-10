# Panduan Tahapan Pengerjaan PD GAPURA melalui VS Code dan Supabase

Panduan ini disusun agar anggota kelompok dapat mengerjakan sistem dari kondisi awal, lalu meneruskan ke workflow praktikum Modul 2.

## A. Pahami bentuk akhir antarmuka yang dituju

Tampilan awal sudah disesuaikan dengan mockup UI pada SDD:

- Login: latar hijau, logo PD GAPURA, input putih membulat, tombol Masuk.
- Beranda: header putih dengan hamburger dan logo; produk pilihan; shortcut Manajemen Stok, Barang Masuk, Laporan, dan Transaksi; ringkasan operasional.
- Navigasi: side drawer putih berisi informasi pemakai, role, menu utama, dan logout.
- Manajemen stok: daftar barang bergambar dengan kode, stok, harga, status, pencarian, edit, dan nonaktif.
- Transaksi: daftar barang, pencarian, tambah ke keranjang, kuantitas, ringkasan total, metode pembayaran, dan simpan transaksi.

Rujukan desain pada dokumen kelompok: SDD halaman 53 (login), 55 (beranda), 56–57 (side drawer), 58 (stok), 59–60 (transaksi/pembayaran), dan 61–62 (rancangan modul ringkasan). Warna dominan hijau-putih dan bentuk list abu-abu membulat dipertahankan.

## B. Persiapan workspace di VS Code

1. Download `pd-gapura-sistem-supabase.zip`.
2. Extract ZIP ke folder proyek, misalnya `C:\wamp64\www\pd-gapura`.
3. Jalankan Visual Studio Code.
4. Pilih **File → Open Folder** dan pilih folder `pd-gapura`.
5. Pada panel Explorer, pastikan folder `config`, `database`, `docs`, dan `public` terlihat.
6. Buka **Terminal → New Terminal**.
7. Pastikan PHP tersedia dengan menjalankan `php -v`.
8. Periksa ekstensi dengan `php -m | findstr /I "pdo_pgsql mbstring"`.

Jika ekstensi `pdo_pgsql` belum muncul, aktifkan pada `php.ini` yang dipakai PHP CLI. WAMP boleh menyediakan binary PHP lokal, tetapi database aplikasi tetap Supabase, bukan MySQL lokal.

## C. Siapkan Supabase

1. Buka https://supabase.com/dashboard.
2. Buat project baru bernama `pd-gapura`.
3. Simpan password database project dengan aman.
4. Setelah project aktif, masuk ke **SQL Editor → New Query**.
5. Di VS Code, buka `database/schema.sql`.
6. Salin seluruh isi file dan jalankan di SQL Editor Supabase.
7. Buka **Table Editor** dan pastikan tabel-tabel PD GAPURA sudah muncul.
8. Jangan membuat ulang tabel secara manual bila SQL berhasil dijalankan.

## D. Atur koneksi PHP

1. Dari Supabase, buka **Connect** / **Project Settings → Database**.
2. Ambil detail **Session Pooler**. Jangan menebak host atau username; salin dari dashboard.
3. Di VS Code, duplikat `config/database.local.example.php`.
4. Ubah nama hasil salinan menjadi `database.local.php`.
5. Isikan host, port, database, username, password, dan `sslmode=require`.
6. Simpan. File lokal ini tidak boleh di-commit ke GitHub.

## E. Jalankan aplikasi

Pada terminal VS Code, jalankan dari root proyek:

```powershell
php -S 127.0.0.1:8000 -t public
```

Buka browser ke `http://127.0.0.1:8000/`. Terminal harus tetap hidup selama aplikasi dipakai. Untuk berhenti, tekan `Ctrl + C`.

Jika halaman login tampil tetapi login gagal, jangan langsung mengubah kode. Cek koneksi Supabase terlebih dahulu melalui konfigurasi, PHP error log, dan response endpoint.

## F. Cek antarmuka sesuai referensi SDD

1. Amati halaman login: logo, latar hijau, kolom input membulat, dan tombol.
2. Login sebagai Pemilik. Periksa beranda dengan produk pilihan, menu cepat, ringkasan, dan tabel aktivitas.
3. Tekan hamburger. Periksa side drawer, informasi role, daftar menu, dan tombol keluar.
4. Buka Manajemen Stok. Coba cari barang, edit, dan nonaktifkan data uji.
5. Buka Transaksi. Tambahkan beberapa barang, atur kuantitas, lihat total, pilih pembayaran, dan simpan transaksi uji.
6. Pastikan layout tetap terbaca ketika jendela browser dipersempit.

Akun uji database: `owner / owner123` dan `kasir / kasir123`.

## G. Lakukan workflow praktikum

Workflow utama yang direkomendasikan adalah transaksi penjualan.

1. Login sebagai kasir.
2. Pilih menu Transaksi Penjualan.
3. Uji validasi keranjang kosong.
4. Tambahkan barang dan uji jumlah nol atau nilai tidak valid.
5. Uji kuantitas melebihi stok.
6. Uji nominal pembayaran kurang/lebih dari total.
7. Isi data valid lalu simpan transaksi.
8. Rekam loading, notifikasi berhasil/error, serta hasil akhir di antarmuka.
9. Buka Developer Tools browser → Network. Pilih request POST `api.php?route=sales`, rekam Request Payload, HTTP status, dan Response JSON.
10. Buka Supabase → Table Editor atau SQL Editor. Tunjukkan record pada `transaksi`, `detail_transaksi`, `pembayaran`, dan stok terkini pada `barang`.

## H. Commit repository dan video

1. Pastikan `config/database.local.php` tidak ikut di-commit.
2. Tambahkan source code dan SQL schema ke repository kelompok.
3. Commit dengan pesan yang jelas, misalnya `Implementasi UI PD GAPURA dan koneksi Supabase`.
4. Rekam demo maksimal lima menit: login, validasi negatif, transaksi valid, Network request/response, dan bukti database.
5. Lengkapi laporan Modul 2 dan berita acara sesuai arahan dosen.

## I. Urutan kerja kelompok yang paling aman

1. Satu anggota menyiapkan Supabase dan memastikan SQL berhasil dijalankan.
2. Satu anggota menyiapkan konfigurasi PHP serta menguji koneksi.
3. Anggota frontend memeriksa tampilan dan alur dari VS Code.
4. Anggota backend/QA menguji endpoint dan validasi.
5. Kelompok melakukan pengujian end-to-end bersama, merekam bukti, lalu memperbarui repository.

Jangan langsung mengubah banyak bagian sekaligus sebelum login dan koneksi database berhasil. Setiap perubahan perlu diuji agar sumber error mudah ditemukan.
