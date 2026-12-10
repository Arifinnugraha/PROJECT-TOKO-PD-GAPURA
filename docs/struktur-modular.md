# Struktur Modular PD GAPURA

## Backend

- `api.php`: entry point API, CSRF check, pemetaan endpoint, dan exception handling.
- `app/modules/auth.php`: login, cek sesi, logout.
- `app/modules/dashboard.php`: ringkasan dashboard.
- `app/modules/inventory.php`: endpoint `products`.
- `app/modules/suppliers.php`: endpoint `suppliers`.
- `app/modules/receipts.php`: endpoint `receipts`.
- `app/modules/sales.php`: endpoint `sales`.
- `app/modules/payments.php`: endpoint `payments`.
- `app/modules/reports.php`: endpoint `reports`.
- `app/modules/access-requests.php`: endpoint `access-requests`.
- `app/modules/logs.php`: endpoint `logs`.

Setiap modul menerima PDO, route, HTTP method, dan input JSON. Bentuk route, method, payload, dan response dipertahankan dari implementasi sebelum pemisahan. Handler memanggil `respond()` yang menghentikan request setelah mengirim response.

## Frontend

- `public/assets/app.js`: state, API client, helper UI umum.
- `public/assets/js/modules/auth-dashboard.js`: init event awal, login/logout, navigasi, dashboard.
- `public/assets/js/modules/products.js`: manajemen barang dan stok.
- `public/assets/js/modules/suppliers-receipts.js`: data supplier dan penerimaan barang.
- `public/assets/js/modules/sales.js`: transaksi, keranjang, dan pembayaran.
- `public/assets/js/modules/reports.js`: laporan, permintaan akses, dan log aktivitas.
- `public/assets/js/modules/events.js`: event delegation klik, submit, input, dan change.
- `public/assets/js/app-init.js`: menjalankan `init()` setelah seluruh skrip dimuat.

Skrip menggunakan classic script dengan atribut `defer` dan urutan eksplisit di `public/index.php`. Tidak membutuhkan bundler atau `npm install`. Jangan mengubah urutan pemuatan tanpa menguji ulang.

## Alasan pemisahan

Pemisahan ini mengurangi kebutuhan anggota mengedit file API dan JavaScript besar yang sama. Perubahan lebih mudah ditinjau melalui branch/PR. Beberapa file integrasi (`api.php`, `public/index.php`, `public/assets/app.js`, `public/assets/js/modules/events.js`) masih bersifat bersama dan sebaiknya dikelola koordinator.
