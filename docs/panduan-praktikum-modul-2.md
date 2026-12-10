# Panduan Praktikum Modul 2 — Implementasi Workflow End-to-End

Dokumen ini membantu kelompok menyiapkan bukti sesuai bagian tugas dan deliverables pada modul. Database yang digunakan adalah Supabase PostgreSQL; tidak memakai MySQL lokal atau phpMyAdmin.

## A. Workflow yang direkomendasikan

Gunakan **transaksi penjualan** sebagai workflow utama. Alur ini mudah ditunjukkan dari antarmuka sampai data berubah pada beberapa tabel database.

**Aktor:** Kasir  
**Pre-condition:** Kasir sudah login dan barang tersedia dalam stok.  
**Input utama:** daftar barang, jumlah barang, metode pembayaran, jumlah yang dibayar.  
**Proses backend:** validasi input, cek stok, hitung total dari harga database, simpan transaksi, simpan detail, simpan pembayaran, kurangi stok.  
**Output:** pesan berhasil, ID transaksi, status pembayaran, data riwayat transaksi, dan stok terbaru di Supabase.

## B. Jenis validasi yang dapat didemonstrasikan

Minimal tiga jenis pemeriksaan diminta dalam instruksi tugas. Pada implementasi ini tersedia lebih dari tiga:

1. **Required validation:** keranjang tidak boleh kosong; barang dan metode pembayaran harus dipilih.
2. **Type / numeric validation:** jumlah barang harus berupa bilangan bulat dan jumlah pembayaran harus angka.
3. **Minimum validation:** jumlah barang minimal 1 dan pembayaran minimal 0.
4. **Foreign-key / existence validation:** ID barang harus benar-benar terdaftar dan masih aktif.
5. **Business validation:** jumlah barang tidak boleh melebihi stok dan jumlah bayar harus sama dengan total jika transaksi dinyatakan lunas.

Validasi dilakukan pada sisi browser untuk membantu pengguna dan diulang pada backend agar data tidak hanya bergantung pada pemeriksaan UI.

## C. Persiapan menjalankan workflow

1. Pastikan script `database/schema.sql` sudah dijalankan pada **Supabase Dashboard → SQL Editor**.
2. Pastikan koneksi server PHP sudah diarahkan ke session pooler Supabase dan ekstensi `pdo_pgsql` aktif.
3. Jalankan website melalui domain hosting kelompok. Untuk pengembangan lokal tanpa WAMP/MySQL, dapat menggunakan PHP CLI dengan perintah `php -S 127.0.0.1:8000 -t public` setelah PHP CLI dan `pdo_pgsql` siap.
4. Login menggunakan akun `kasir` dengan password `kasir123`.
5. Buka menu **Transaksi Penjualan**.
6. Tambahkan satu atau lebih barang ke keranjang.
7. Atur jumlah barang, pilih metode pembayaran **Tunai**, lalu pastikan jumlah dibayar sama dengan total.
8. Klik **Simpan Transaksi**.
9. Pastikan indikator loading muncul, kemudian UI menampilkan notifikasi berhasil.
10. Pastikan transaksi muncul pada tabel Riwayat Penjualan.
11. Buka menu **Data Barang** atau muat ulang halaman transaksi untuk melihat stok sudah berkurang.
12. Buka **Supabase Dashboard → Table Editor** dan periksa tabel transaksi, detail transaksi, pembayaran, serta barang.

## D. Empat skenario validasi untuk screenshot

Ambil screenshot saat pesan error muncul. Lakukan pengujian pada lingkungan data uji, bukan data toko sebenarnya.

| No. | Skenario | Langkah uji | Hasil yang diharapkan |
|---|---|---|---|
| 1 | Keranjang kosong | Jangan tambahkan barang, lalu coba simpan transaksi | UI menolak penyimpanan dengan pesan keranjang kosong |
| 2 | Jumlah barang tidak valid | Ubah jumlah menjadi 0 atau nilai bukan bilangan bulat jika browser mengizinkan | Jumlah ditolak; tidak ada transaksi tersimpan |
| 3 | Stok tidak mencukupi | Pilih barang, masukkan jumlah melebihi stok tersedia | Backend menolak request dan menampilkan pesan stok tidak cukup |
| 4 | Jumlah pembayaran tidak sesuai | Pilih Tunai tetapi isi jumlah bayar lebih kecil/besar dari total | Backend menolak request; transaksi tidak dibuat |

Untuk memperlihatkan validasi backend, gunakan Developer Tools → Network dan pastikan request yang gagal memperoleh status HTTP `422` dengan response JSON `success: false`.

## E. Screenshot evidence yang perlu dikumpulkan

1. **UI workflow:** halaman keranjang transaksi sebelum disimpan.
2. **Loading state:** overlay “Memproses data...” ketika submit berlangsung.
3. **Success state:** notifikasi transaksi berhasil dan transaksi muncul di riwayat.
4. **Validation evidence:** empat skenario pada tabel bagian D.
5. **Network request/response:** buka Developer Tools → Network → Fetch/XHR, pilih request `api.php?route=sales`, lalu screenshot bagian Headers, Payload, dan Response.
6. **Database:** screenshot record baru pada tabel `transaksi`, `detail_transaksi`, `pembayaran`, serta stok pada tabel `barang` di Supabase Table Editor.

Untuk request sukses, HTTP status yang diharapkan adalah `201 Created`. Untuk data tidak valid, status yang diharapkan adalah `422 Unprocessable Entity`. Status lainnya yang digunakan antara lain `401 Unauthorized`, `403 Forbidden`, dan `500 Internal Server Error`.

## F. Contoh request dan response

Request dibuat dengan HTTP `POST` ke `api.php?route=sales` (body JSON disederhanakan):

```json
{
  "items": [
    { "id_barang": 1, "jumlah": 2 }
  ],
  "metode_pembayaran": "Tunai",
  "jumlah_bayar": 124000
}
```

Contoh response sukses:

```json
{
  "success": true,
  "message": "Transaksi berhasil disimpan dan stok telah diperbarui.",
  "data": {
    "id_transaksi": 1,
    "total": 124000,
    "status_transaksi": "Lunas"
  }
}
```

Nilai ID dan total pada response nyata mengikuti data di database saat pengujian.

## G. Verifikasi persistensi database Supabase

Buka **Supabase Dashboard → SQL Editor** dan jalankan query PostgreSQL berikut:

```sql
SELECT * FROM public.transaksi ORDER BY id_transaksi DESC LIMIT 5;
SELECT * FROM public.detail_transaksi ORDER BY id_detail_transaksi DESC LIMIT 10;
SELECT * FROM public.pembayaran ORDER BY id_pembayaran DESC LIMIT 5;
SELECT id_barang, kode_barang, nama_barang, stok FROM public.barang ORDER BY id_barang;
```

Bukti pentingnya bukan hanya notifikasi berhasil, tetapi transaksi dan detail benar-benar ada di Supabase serta stok barang berubah sesuai jumlah yang terjual.

## H. Demo video maksimal 5 menit

- **0:00–0:30** — Perkenalkan sistem PD GAPURA dan login sebagai kasir.
- **0:30–1:15** — Tampilkan daftar barang dan stok awal.
- **1:15–2:20** — Buat transaksi: pilih barang, ubah jumlah, lihat total, dan simpan.
- **2:20–3:00** — Tampilkan status berhasil, riwayat transaksi, serta stok setelah transaksi.
- **3:00–4:00** — Tampilkan satu atau dua validasi gagal dan request/response Network.
- **4:00–5:00** — Tampilkan record pada Supabase Table Editor dan simpulkan workflow end-to-end.

## I. Git commit

Dari folder utama proyek, jalankan:

```bash
git status
git add .
git commit -m "Implementasi workflow transaksi penjualan PD GAPURA dengan Supabase"
git push
```

Pastikan `config/database.local.php` tidak masuk commit. Simpan URL repository dan hash commit untuk dicantumkan dalam deliverables.
